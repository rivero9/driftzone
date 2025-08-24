<?php

require '../../config/config.php';
require '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../../index.php");
    exit;
}

function isNull(array $data) {
    foreach ($data as $value) {
        if (!isset($value) || $value === '') {
            return true;
        }
    }
    return false;
}

$db = new Database();
$con = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || !isset($_SESSION['token']) || $_POST['token'] !== $_SESSION['token']) {
        $_SESSION['msg'] = 'Error de seguridad: Token CSRF inválido.';
        header("Location: ../products.php");
        exit;
    }
    
    unset($_SESSION['token']);

    $action = $_POST['action'] ?? null;
    
    if ($action === 'add' || $action === 'update') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio = $_POST['precio'] ?? 0;
        $categoria_id = $_POST['categoria'] ?? 0;
        $stock = $_POST['stock'] ?? 0;
        $activo = isset($_POST['activo']) ? 1 : 0;
        $id = $_POST['id'] ?? null;
        
        $errors = [];
        
        if (isNull([$nombre, $descripcion, $precio, $categoria_id, $stock])) {
            $errors[] = 'Todos los campos obligatorios deben ser completados.';
        }
        
        if (!preg_match( '/^[\p{L}\p{N}\s.,;!?"()@#$%\^&*+-=<>\/|\[\]{}~`´:áéíóúÁÉÍÓÚñÑ]+$/u', $nombre)) {
            $errors[] = 'El nombre contiene caracteres inválidos o es solo numérico.';
        }
        if (!preg_match('/^[\p{L}\p{N}\s.,;!?"()@#$%\^&*+-=<>\/|\[\]{}~`´:áéíóúÁÉÍÓÚñÑ]+$/u', $descripcion)) {
            $errors[] = 'La descripción contiene caracteres inválidos o es solo numérica.';
        }
        
        if (!is_numeric($precio) || $precio <= 0) {
            $errors[] = 'El precio debe ser un valor numérico mayor a cero.';
        }
        if (!is_numeric($categoria_id) || $categoria_id <= 0) {
            $errors[] = 'Debe seleccionar una categoría válida.';
        }
        if (!is_numeric($stock) || $stock < 0) {
            $errors[] = 'El stock debe ser un valor numérico positivo.';
        }

        $ruta_imagen = null;
        $target_dir = "../../images/products/";
        $max_file_size = 5 * 1024 * 1024;
        
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Error al subir la imagen.';
            } else {
                $file_info = getimagesize($_FILES['imagen']['tmp_name']);
                if ($file_info === false) {
                    $errors[] = 'El archivo no es una imagen válida.';
                }
                
                $imageFileType = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png'];
                if (!in_array($imageFileType, $allowed_types)) {
                    $errors[] = 'Solo se permiten archivos JPG, JPEG y PNG.';
                }

                if ($_FILES['imagen']['size'] > $max_file_size) {
                    $errors[] = 'La imagen es demasiado grande (máx 5MB).';
                }

                if (empty($errors)) {
                    $unique_name = uniqid('prod_', true) . '.' . $imageFileType;
                    $target_file = $target_dir . $unique_name;
                    
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $target_file)) {
                        $ruta_imagen = 'images/products/' . $unique_name;
                    } else {
                        $errors[] = 'Error al subir la imagen. Verifica los permisos del servidor.';
                    }
                }
            }
        } elseif ($action === 'add') {
             $errors[] = 'Debe seleccionar una imagen para el nuevo producto.';
        }

        if (!empty($errors)) {
            $_SESSION['msg'] = implode('<br>', $errors);
            $_SESSION['form_data'] = $_POST;
            header("Location: ../" . ($action === 'add' ? 'new_product.php' : 'edit_product.php?id=' . $id));
            exit;
        }

        if ($action === 'add') {
            $sql = $con->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, categoria, activo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($sql->execute([$nombre, $descripcion, $precio, $stock, $categoria_id, $activo, $ruta_imagen])) {
                $_SESSION['msg'] = 'Producto añadido con éxito.';
            } else {
                $_SESSION['msg'] = 'Error al guardar el producto en la base de datos.';
            }
        }
    
        if ($action === 'update') {
            $query = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, categoria = ?, activo = ? WHERE id = ?";
            $params = [$nombre, $descripcion, $precio, $stock, $categoria_id, $activo, $id];

            if ($ruta_imagen) {
                $query = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, categoria = ?, activo = ?, imagen = ? WHERE id = ?";
                
                $sql_old_img = $con->prepare("SELECT imagen FROM productos WHERE id = ? LIMIT 1");
                $sql_old_img->execute([$id]);
                $old_img_row = $sql_old_img->fetch(PDO::FETCH_ASSOC);

                if ($old_img_row && !empty($old_img_row['imagen'])) {
                    $old_img_path = "../../" . $old_img_row['imagen'];
                    if (file_exists($old_img_path)) {
                        unlink($old_img_path);
                    }
                }
                
                $params = [$nombre, $descripcion, $precio, $stock, $categoria_id, $activo, $ruta_imagen, $id];
            }
            
            $sql = $con->prepare($query);
            if ($sql->execute($params)) {
                $_SESSION['msg'] = 'Producto actualizado con éxito.';
            } else {
                $_SESSION['msg'] = 'Error al actualizar el producto en la base de datos.';
            }
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if ($id && is_numeric($id)) {
            $sql_delete = $con->prepare("UPDATE productos SET eliminado = 1 WHERE id = ?");
            if ($sql_delete->execute([$id])) {
                $_SESSION['msg'] = 'Producto eliminado con éxito.';
            } else {
                $_SESSION['msg'] = 'Error al eliminar el producto de la base de datos.';
            }
        } else {
            $_SESSION['msg'] = 'ID de producto inválido para la eliminación.';
        }
    }

    header("Location: ../products.php");
    exit;
}

$_SESSION['msg'] = 'Petición inválida.';
header("Location: ../products.php");
exit;