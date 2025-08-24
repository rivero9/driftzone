<?php

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../config/database.php';

$response = ['success' => false, 'message' => '', 'data' => []];

// 1. Verificar si el usuario es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    http_response_code(401);
    $response['message'] = 'Acceso no autorizado.';
    echo json_encode($response);
    exit;
}

$db = new Database();
$con = $db->connect();

// 2. Obtener fechas del request (si no existen, usar por defecto)
$getStartDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$getEndDate = $_GET['end_date'] ?? date('Y-m-d');

$startDate = new DateTime($getStartDate);
$startDate = $startDate->format('Y-m-d 00:00:00');

$endDate = new DateTime($getEndDate);
$endDate = $endDate->format('Y-m-d 23:59:59');


try {
    // 3. Lógica para obtener los datos clave del dashboard (KPIs) del PERIODO ACTUAL
    $sql_ventas_actual = "SELECT 
        COUNT(id) AS total_pedidos,
        COALESCE(SUM(total), 0) AS total_ingresos,
        COALESCE(AVG(total), 0) AS valor_promedio_pedido
        FROM compra 
        WHERE fecha BETWEEN :start_date AND :end_date + INTERVAL 1 DAY";
    $stmt_ventas_actual = $con->prepare($sql_ventas_actual);
    $stmt_ventas_actual->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $ventas_data_actual = $stmt_ventas_actual->fetch(PDO::FETCH_ASSOC);

    // 4. Lógica para obtener los datos clave del dashboard (KPIs) del PERIODO ANTERIOR
    $start_date_obj = new DateTime($startDate);
    $end_date_obj = new DateTime($endDate);
    $interval = $start_date_obj->diff($end_date_obj);
    $days = $interval->days + 1;
    
    $prev_end_date = new DateTime($startDate);
    $prev_end_date->modify('-1 day');
    $prev_start_date = new DateTime($prev_end_date->format('Y-m-d'));
    $prev_start_date->modify("-{$days} days");

    $sql_ventas_prev = "SELECT 
        COUNT(id) AS total_pedidos,
        COALESCE(SUM(total), 0) AS total_ingresos,
        COALESCE(AVG(total), 0) AS valor_promedio_pedido
        FROM compra 
        WHERE fecha BETWEEN :prev_start_date AND :prev_end_date + INTERVAL 1 DAY";
    $stmt_ventas_prev = $con->prepare($sql_ventas_prev);
    $stmt_ventas_prev->execute([
        ':prev_start_date' => $prev_start_date->format('Y-m-d'), 
        ':prev_end_date' => $prev_end_date->format('Y-m-d')
    ]);
    $ventas_data_prev = $stmt_ventas_prev->fetch(PDO::FETCH_ASSOC);

    $sql_stock_bajo = "SELECT COUNT(id) AS productos_bajo_stock FROM productos WHERE stock <= 10";
    $stmt_stock_bajo = $con->prepare($sql_stock_bajo);
    $stmt_stock_bajo->execute();
    $stock_data = $stmt_stock_bajo->fetch(PDO::FETCH_ASSOC);

    // Consulta para total de usuarios del periodo actual
    $sql_usuarios_actual = "SELECT COUNT(id) AS total_usuarios FROM clientes WHERE fecha_creacion BETWEEN :start_date AND :end_date + INTERVAL 1 DAY";
    $stmt_usuarios_actual = $con->prepare($sql_usuarios_actual);
    $stmt_usuarios_actual->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $usuarios_data_actual = $stmt_usuarios_actual->fetch(PDO::FETCH_ASSOC);
    
    // Consulta para total de usuarios del periodo anterior
    $sql_usuarios_prev = "SELECT COUNT(id) AS total_usuarios FROM clientes WHERE fecha_creacion BETWEEN :prev_start_date AND :prev_end_date + INTERVAL 1 DAY";
    $stmt_usuarios_prev = $con->prepare($sql_usuarios_prev);
    $stmt_usuarios_prev->execute([
        ':prev_start_date' => $prev_start_date->format('Y-m-d'), 
        ':prev_end_date' => $prev_end_date->format('Y-m-d')
    ]);
    $usuarios_data_prev = $stmt_usuarios_prev->fetch(PDO::FETCH_ASSOC);
    
    $sql_promociones = "SELECT COUNT(id) AS promociones_vigentes FROM promociones WHERE fecha_inicio <= NOW() AND fecha_fin >= NOW()";
    $stmt_promociones = $con->prepare($sql_promociones);
    $stmt_promociones->execute();
    $promociones_data = $stmt_promociones->fetch(PDO::FETCH_ASSOC);
    
    // 5. Preparar datos para los gráficos
    // Ventas por día
    $sql_ventas_historial = "SELECT 
        DATE(fecha) as fecha_dia,
        COALESCE(SUM(total), 0) as ventas_diarias
        FROM compra
        WHERE fecha BETWEEN :start_date AND :end_date + INTERVAL 1 DAY
        GROUP BY fecha_dia
        ORDER BY fecha_dia ASC";
    $stmt_historial = $con->prepare($sql_ventas_historial);
    $stmt_historial->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $ventas_historial = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);

    $all_dates = [];
    $current_date_charts = new DateTime($startDate);
    $end_date_charts = new DateTime($endDate);
    while ($current_date_charts <= $end_date_charts) {
        $all_dates[$current_date_charts->format('Y-m-d')] = 0;
        $current_date_charts->modify('+1 day');
    }
    foreach ($ventas_historial as $row) {
        $all_dates[$row['fecha_dia']] = $row['ventas_diarias'];
    }
    $daily_sales_labels = array_map(function($date) { return date('d M', strtotime($date)); }, array_keys($all_dates));
    $daily_sales_data = array_values($all_dates);

    $sql_top_products = "SELECT p.nombre, SUM(dc.cantidad) as total_vendido 
        FROM detalle_compra dc
        JOIN productos p ON dc.id_producto = p.id
        JOIN compra c ON dc.id_compra = c.id
        WHERE c.fecha BETWEEN :start_date AND :end_date + INTERVAL 1 DAY
        GROUP BY p.nombre
        ORDER BY total_vendido DESC
        LIMIT 5";
    $stmt_top_products = $con->prepare($sql_top_products);
    $stmt_top_products->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $top_products = $stmt_top_products->fetchAll(PDO::FETCH_ASSOC);

    $sql_sales_by_cat = "SELECT cat.nombre, COALESCE(SUM(dc.cantidad), 0) as total_vendido 
        FROM detalle_compra dc 
        JOIN productos p ON dc.id_producto = p.id 
        JOIN categorias cat ON p.categoria = cat.id 
        JOIN compra c ON dc.id_compra = c.id
        WHERE c.fecha BETWEEN :start_date AND :end_date + INTERVAL 1 DAY 
        GROUP BY cat.nombre";
    $stmt_sales_by_cat = $con->prepare($sql_sales_by_cat);
    $stmt_sales_by_cat->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $sales_by_cat = $stmt_sales_by_cat->fetchAll(PDO::FETCH_ASSOC);

    $sql_orders_by_status = "SELECT estado_pedido, COUNT(id) as total FROM compra WHERE fecha BETWEEN :start_date AND :end_date + INTERVAL 1 DAY GROUP BY estado_pedido";
    $stmt_orders_by_status = $con->prepare($sql_orders_by_status);
    $stmt_orders_by_status->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $orders_by_status = $stmt_orders_by_status->fetchAll(PDO::FETCH_ASSOC);

    $sql_new_users = "SELECT DATE(fecha_creacion) as fecha, COUNT(id) as total FROM clientes WHERE fecha_creacion BETWEEN :start_date AND :end_date + INTERVAL 1 DAY GROUP BY fecha ORDER BY fecha ASC";
    $stmt_new_users = $con->prepare($sql_new_users);
    $stmt_new_users->execute([':start_date' => $startDate, ':end_date' => $endDate]);
    $new_users_data = $stmt_new_users->fetchAll(PDO::FETCH_ASSOC);

    $all_dates_users = array_fill_keys(array_keys($all_dates), 0);
    foreach ($new_users_data as $row) {
        if (isset($all_dates_users[$row['fecha']])) {
            $all_dates_users[$row['fecha']] = $row['total'];
        }
    }
    $new_users_labels = array_map(function($date) { return date('d M', strtotime($date)); }, array_keys($all_dates_users));
    $new_users_data = array_values($all_dates_users);
    
    // Combinar todos los datos
    $response['success'] = true;
    $response['data'] = [
        'kpis_actual' => array_merge($ventas_data_actual, $stock_data, $usuarios_data_actual, $promociones_data),
        'kpis_prev' => array_merge($ventas_data_prev, $usuarios_data_prev),
        'charts' => [
            'daily_sales' => ['labels' => $daily_sales_labels, 'data' => $daily_sales_data],
            'top_products' => $top_products,
            'sales_by_category' => $sales_by_cat,
            'orders_by_status' => $orders_by_status,
            'new_users' => ['labels' => $new_users_labels, 'data' => $new_users_data]
        ]
    ];

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Error de base de datos: ' . $e->getMessage();
}

echo json_encode($response);