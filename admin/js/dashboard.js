"use strict";

flatpickr("#startDate", {
  dateFormat: "Y-m-d",
  locale: "es",
});

flatpickr("#endDate", {
  dateFormat: "Y-m-d",
  locale: "es",
});

let dailySalesChart, topProductsChart, salesByCategoryChart, ordersByStatusChart, newUsersChart;

const CHART_COLORS_BLUE = {
    navy: '#0D47A1',
    royal: '#1976D2',
    bright: '#42A5F5',
    sky: '#90CAF9',
    light: '#E3F2FD'
};

const CHART_PALETTE = [
    CHART_COLORS_BLUE.navy,
    CHART_COLORS_BLUE.royal,
    CHART_COLORS_BLUE.bright,
    CHART_COLORS_BLUE.sky,
    CHART_COLORS_BLUE.light
];

function updateDifferential(currentValue, previousValue, elementId) {
    const diffElement = document.getElementById(elementId);
    if (!diffElement) return;

    let percentageChange = 0;
    if (previousValue > 0) {
        percentageChange = ((currentValue - previousValue) / previousValue) * 100;
    } else if (currentValue > 0) {
        percentageChange = 100;
    }
    
    diffElement.classList.remove('bg-green-100', 'text-green-700', 'bg-red-100', 'text-red-700', 'bg-light-100', 'text-light-500');
    diffElement.innerHTML = '';

    const icon = document.createElement('i');
    
    if (percentageChange > 0) {
        diffElement.classList.add('bg-green-100', 'text-green-700');
        icon.className = 'fas fa-arrow-up mr-1';
    } else if (percentageChange < 0) {
        diffElement.classList.add('bg-red-100', 'text-red-700');
        icon.className = 'fas fa-arrow-down mr-1';
    } else {
        diffElement.classList.add('bg-light-100', 'text-light-500');
        icon.className = 'fas fa-minus mr-1';
    }

    const valueSpan = document.createElement('span');
    valueSpan.textContent = `${percentageChange.toFixed(2)}%`;
    
    diffElement.appendChild(icon);
    diffElement.appendChild(valueSpan);
}

function destroyCharts() {
    if (dailySalesChart) { dailySalesChart.destroy(); dailySalesChart = null; }
    if (topProductsChart) { topProductsChart.destroy(); topProductsChart = null; }
    if (salesByCategoryChart) { salesByCategoryChart.destroy(); salesByCategoryChart = null; }
    if (ordersByStatusChart) { ordersByStatusChart.destroy(); ordersByStatusChart = null; }
    if (newUsersChart) { newUsersChart.destroy(); newUsersChart = null; }
}

function updateChart(chart, type, elementId, labels, data, options = {}) {
    const ctx = document.getElementById(elementId);
    if (!ctx) return null;

    if (chart) {
        chart.data.labels = labels;
        chart.data.datasets[0].data = data;
        if (options.colors) {
            chart.data.datasets[0].backgroundColor = options.colors;
        }
        chart.update();
        return chart;
    } else {
        return new Chart(ctx, {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: options.colors || CHART_COLORS_BLUE.navy,
                    borderColor: options.colors || CHART_COLORS_BLUE.navy,
                    ...options.datasetConfig
                }]
            },
            options: options.chartOptions
        });
    }
}

async function fetchDashboardData() {
    destroyCharts();

    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const url = `lessons/get_dashboard_data.php?start_date=${startDate}&end_date=${endDate}`;
    const errorMessageDiv = document.getElementById('date-error-message');
    
    if (startDate > endDate) {
        errorMessageDiv.classList.remove('hidden');
        return;
    }

    try {
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            const kpisActual = data.data.kpis_actual;
            const kpisPrev = data.data.kpis_prev;
            
            document.getElementById('totalIngresos').innerText = ` $${parseFloat(kpisActual.total_ingresos).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            document.getElementById('totalPedidos').innerText = kpisActual.total_pedidos;
            document.getElementById('valorPromedio').innerText = ` $${parseFloat(kpisActual.valor_promedio_pedido).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            document.getElementById('stockBajo').innerText = kpisActual.productos_bajo_stock;
            document.getElementById('promocionesVigentes').innerText = kpisActual.promociones_vigentes;
            document.getElementById('totalUsuarios').innerText = kpisActual.total_usuarios;
            
            updateDifferential(kpisActual.total_ingresos, kpisPrev.total_ingresos, 'ingresos-diff');
            updateDifferential(kpisActual.total_pedidos, kpisPrev.total_pedidos, 'pedidos-diff');
            updateDifferential(kpisActual.valor_promedio_pedido, kpisPrev.valor_promedio_pedido, 'promedio-diff');
            updateDifferential(kpisActual.total_usuarios, kpisPrev.total_usuarios, 'usuarios-diff');

            // Renderizar gráficos con la nueva paleta
            dailySalesChart = updateChart(dailySalesChart, 'line', 'dailySalesChart', data.data.charts.daily_sales.labels, data.data.charts.daily_sales.data, {
                datasetConfig: { label: 'Ventas Diarias', tension: 0.4, fill: true, backgroundColor: CHART_COLORS_BLUE.navy + '30', borderColor: CHART_COLORS_BLUE.navy },
                chartOptions: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
            });

            const topProductsLabels = data.data.charts.top_products.map(item => item.nombre);
            const topProductsData = data.data.charts.top_products.map(item => item.total_vendido);
            topProductsChart = updateChart(topProductsChart, 'bar', 'topProductsChart', topProductsLabels, topProductsData, {
                datasetConfig: { label: 'Unidades Vendidas' },
                colors: CHART_PALETTE,
                chartOptions: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
            });
            
            newUsersChart = updateChart(newUsersChart, 'bar', 'newUsersChart', data.data.charts.new_users.labels, data.data.charts.new_users.data, {
                datasetConfig: { label: 'Nuevos Usuarios', backgroundColor: CHART_COLORS_BLUE.royal, borderColor: CHART_COLORS_BLUE.royal },
                chartOptions: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
            });

            const salesByCatData = data.data.charts.sales_by_category.map(item => item.total_vendido);
            const totalSalesByCat = salesByCatData.reduce((sum, value) => sum + parseFloat(value), 0);
            const salesByCatCanvas = document.getElementById('salesByCategoryChart');
            const salesByCatMessage = document.getElementById('noDataSalesByCat');
            if (totalSalesByCat > 0) {
                salesByCatCanvas.style.display = 'block';
                salesByCatMessage.style.display = 'none';
                const salesByCatLabels = data.data.charts.sales_by_category.map(item => item.nombre);
                salesByCategoryChart = updateChart(salesByCategoryChart, 'doughnut', 'salesByCategoryChart', salesByCatLabels, salesByCatData, {
                    colors: CHART_PALETTE,
                    chartOptions: { responsive: true, maintainAspectRatio: false }
                });
            } else {
                salesByCatCanvas.style.display = 'none';
                salesByCatMessage.style.display = 'block';
                if(salesByCategoryChart) salesByCategoryChart.destroy();
            }

            const ordersByStatusData = data.data.charts.orders_by_status.map(item => item.total);
            const totalOrdersByStatus = ordersByStatusData.reduce((sum, value) => sum + parseFloat(value), 0);
            const ordersByStatusCanvas = document.getElementById('ordersByStatusChart');
            const ordersByStatusMessage = document.getElementById('noDataOrdersByStatus');
            if (totalOrdersByStatus > 0) {
                ordersByStatusCanvas.style.display = 'block';
                ordersByStatusMessage.style.display = 'none';
                const ordersByStatusLabels = data.data.charts.orders_by_status.map(item => item.estado_pedido);
                ordersByStatusChart = updateChart(ordersByStatusChart, 'pie', 'ordersByStatusChart', ordersByStatusLabels, ordersByStatusData, {
                    colors: CHART_PALETTE,
                    chartOptions: { responsive: true, maintainAspectRatio: false }
                });
            } else {
                ordersByStatusCanvas.style.display = 'none';
                ordersByStatusMessage.style.display = 'block';
                if(ordersByStatusChart) ordersByStatusChart.destroy();
            }

        } else {
            console.error('Error de la API:', data.message);
            alert('Error: ' + data.message);
        }
    } catch (error) {
        console.error('Error al obtener datos del dashboard:', error);
    }
}

function initSection() {
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    
    const today = new Date();
    const last30Days = new Date(today);
    last30Days.setDate(today.getDate() - 30);
    
    startDate.value = last30Days.toISOString().split('T')[0];
    endDate.value = today.toISOString().split('T')[0];

    document.getElementById('applyFilter').addEventListener('click', fetchDashboardData);

    fetchDashboardData();
}

window.addEventListener('DOMContentLoaded', ()=> initSection());