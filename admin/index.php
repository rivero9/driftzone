<?php

require '../config/config.php';
require '../config/database.php';

// 1. Verificar si el usuario es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['es_admin'] != 1) {
    header("Location: ../index.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script src="js/dashboard.js" defer></script>
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="p-3 bg-gray-100 min-h-screen body-with-fixed-header">
    <?php include "layout/layout-start.php"; ?>

        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b-2 pb-4">Dashboard</h1>

        <div
            class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4 mb-6 p-4 rounded-xl bg-white border border-gray-200 shadow-sm">
            <div class="flex-1">
                <label for="startDate" class="block text-sm font-medium text-gray-700">Fecha de Inicio</label>
                <input type="date" id="startDate"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
            </div>
            <div class="flex-1">
                <label for="endDate" class="block text-sm font-medium text-gray-700">Fecha de Fin</label>
                <input type="date" id="endDate"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
            </div>
            <div class="flex items-end">
                <button id="applyFilter"
                    class="bg-indigo-600 text-white font-semibold py-2 px-4 rounded-md hover:bg-indigo-700 transition duration-150 ease-in-out">Aplicar</button>
            </div>
        </div>

        <div id="date-error-message" class="hidden p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            La fecha de inicio no puede ser posterior a la fecha de fin.
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 bg-green-200 rounded-full text-green-700">
                            <i class="fas fa-dollar-sign fa-lg"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Total de Ingresos</p>
                            <p id="totalIngresos" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                        </div>
                    </div>
                    <span id="ingresos-diff" class="py-1 px-2 rounded-full text-xs font-medium"></span>
                </div>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 bg-blue-200 rounded-full text-blue-700">
                            <i class="fas fa-shopping-cart fa-lg"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Total de Pedidos</p>
                            <p id="totalPedidos" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                        </div>
                    </div>
                    <span id="pedidos-diff" class="py-1 px-2 rounded-full text-xs font-medium"></span>
                </div>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 bg-purple-200 rounded-full text-purple-700">
                            <i class="fas fa-chart-pie fa-lg"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Promedio Pedido</p>
                            <p id="valorPromedio" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                        </div>
                    </div>
                    <span id="promedio-diff" class="py-1 px-2 rounded-full text-xs font-medium"></span>
                </div>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-yellow-200 rounded-full text-yellow-700">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Stock Bajo</p>
                        <p id="stockBajo" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-red-200 rounded-full text-red-700">
                        <i class="fas fa-gift fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Promociones Vigentes</p>
                        <p id="promocionesVigentes" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 bg-gray-200 rounded-full text-gray-700">
                            <i class="fas fa-users fa-lg"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Total de Usuarios</p>
                            <p id="totalUsuarios" class="mt-1 text-2xl font-semibold text-gray-800">Cargando...</p>
                        </div>
                    </div>
                    <span id="usuarios-diff" class="py-1 px-2 rounded-full text-xs font-medium"></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Ventas Diarias</h3>
                <div class="relative h-72">
                    <canvas id="dailySalesChart"></canvas>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Productos Más Vendidos</h3>
                <div class="relative h-72">
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Ventas por Categoría</h3>
                <div class="relative h-72 flex justify-center items-center">
                    <canvas id="salesByCategoryChart"></canvas>
                    <div id="noDataSalesByCat" class="absolute text-gray-500 text-center hidden">No hay datos de ventas por
                        categoría en este período.</div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Pedidos por Estado</h3>
                <div class="relative h-72 flex justify-center items-center">
                    <canvas id="ordersByStatusChart"></canvas>
                    <div id="noDataOrdersByStatus" class="absolute text-gray-500 text-center hidden">No hay datos de pedidos por
                        estado en este período.</div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Nuevos Usuarios</h3>
                <div class="relative h-72">
                    <canvas id="newUsersChart"></canvas>
                </div>
            </div>
        </div>

        
    <?php include "layout/layout-end.php"; ?>
</body>

</html>