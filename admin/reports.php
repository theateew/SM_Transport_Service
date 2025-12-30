<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Overall Statistics
$overallStats = fetchOne("
    SELECT 
        COUNT(DISTINCT b.id) as total_bookings,
        COUNT(DISTINCT CASE WHEN b.booking_status = 'confirmed' THEN b.id END) as confirmed_bookings,
        COUNT(DISTINCT CASE WHEN b.booking_status = 'cancelled' THEN b.id END) as cancelled_bookings,
        SUM(CASE WHEN p.payment_status = 'success' THEN p.payment_amount ELSE 0 END) as total_revenue,
        COUNT(DISTINCT b.user_id) as unique_customers,
        COUNT(DISTINCT s.id) as total_trips
    FROM bookings b
    LEFT JOIN payments p ON b.id = p.booking_id
    LEFT JOIN schedules s ON b.schedule_id = s.id
    WHERE DATE(b.created_at) BETWEEN '$startDate' AND '$endDate'
");

// Daily Revenue (last 7 days)
$dailyRevenue = fetchAll("
    SELECT 
        DATE(b.created_at) as date,
        COUNT(b.id) as bookings,
        SUM(CASE WHEN p.payment_status = 'success' THEN p.payment_amount ELSE 0 END) as revenue
    FROM bookings b
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE DATE(b.created_at) BETWEEN DATE_SUB('$endDate', INTERVAL 6 DAY) AND '$endDate'
    GROUP BY DATE(b.created_at)
    ORDER BY date ASC
");

// Top Routes
$topRoutes = fetchAll("
    SELECT 
        r.origin_city, r.destination_city,
        COUNT(b.id) as total_bookings,
        SUM(CASE WHEN p.payment_status = 'success' THEN p.payment_amount ELSE 0 END) as revenue
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE DATE(b.created_at) BETWEEN '$startDate' AND '$endDate'
    GROUP BY r.id
    ORDER BY total_bookings DESC
    LIMIT 10
");

// Top Buses
$topBuses = fetchAll("
    SELECT 
        bu.bus_number, bu.bus_type,
        COUNT(b.id) as total_trips,
        COUNT(DISTINCT b.id) as total_bookings,
        SUM(CASE WHEN p.payment_status = 'success' THEN p.payment_amount ELSE 0 END) as revenue
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN buses bu ON s.bus_id = bu.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE DATE(b.created_at) BETWEEN '$startDate' AND '$endDate'
    GROUP BY bu.id
    ORDER BY total_bookings DESC
    LIMIT 10
");

// Payment Methods Distribution
$paymentMethods = fetchAll("
    SELECT 
        p.payment_method,
        COUNT(*) as count,
        SUM(p.payment_amount) as total
    FROM payments p
    WHERE p.payment_status = 'success'
    AND DATE(p.payment_date) BETWEEN '$startDate' AND '$endDate'
    GROUP BY p.payment_method
");

$pageTitle = 'Laporan';
include '../includes/header.php';
?>

<style>
.stat-box {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}
.stat-box:hover {
    transform: translateY(-10px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
.chart-container {
    position: relative;
    height: 300px;
}
</style>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-bar-chart-line"></i> Laporan & Statistik
            </h2>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="card border-0 shadow-sm mb-4 fade-in">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" onclick="window.print()" class="btn btn-success">
                        <i class="bi bi-printer"></i> Cetak
                    </button>
                    <button type="button" onclick="exportToExcel()" class="btn btn-info">
                        <i class="bi bi-file-earmark-excel"></i> Export
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Period Info -->
    <div class="alert alert-info fade-in mb-4">
        <i class="bi bi-calendar-range"></i>
        <strong>Periode Laporan:</strong> <?= formatTanggal($startDate) ?> - <?= formatTanggal($endDate) ?>
    </div>

    <!-- Overall Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-box fade-in">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Pemesanan</h6>
                        <h2 class="mb-0"><?= $overallStats['total_bookings'] ?></h2>
                        <small class="text-success">
                            <i class="bi bi-check-circle"></i> 
                            <?= $overallStats['confirmed_bookings'] ?> dikonfirmasi
                        </small>
                    </div>
                    <i class="bi bi-receipt" style="font-size: 3rem; color: #667eea; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box fade-in" style="animation-delay: 0.1s;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Pendapatan</h6>
                        <h2 class="mb-0 text-success"><?= formatRupiah($overallStats['total_revenue']) ?></h2>
                        <small class="text-muted">
                            <i class="bi bi-cash"></i> Pembayaran lunas
                        </small>
                    </div>
                    <i class="bi bi-cash-stack" style="font-size: 3rem; color: #28a745; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box fade-in" style="animation-delay: 0.2s;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pelanggan Unik</h6>
                        <h2 class="mb-0"><?= $overallStats['unique_customers'] ?></h2>
                        <small class="text-info">
                            <i class="bi bi-people"></i> 
                            <?= $overallStats['total_trips'] ?> perjalanan
                        </small>
                    </div>
                    <i class="bi bi-people" style="font-size: 3rem; color: #17a2b8; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Daily Revenue Chart -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.3s;">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-graph-up"></i> Grafik Pendapatan 7 Hari Terakhir
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.4s;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-wallet2"></i> Metode Pembayaran
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($paymentMethods)): ?>
                        <p class="text-center text-muted">Belum ada data</p>
                    <?php else: ?>
                        <?php foreach ($paymentMethods as $method): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><?= ucfirst($method['payment_method']) ?></span>
                                    <strong><?= $method['count'] ?> transaksi</strong>
                                </div>
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar bg-success" 
                                         style="width: <?= ($method['count'] / array_sum(array_column($paymentMethods, 'count'))) * 100 ?>%">
                                        <?= formatRupiah($method['total']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Top Routes -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.5s;">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-star-fill"></i> Rute Terpopuler
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rute</th>
                                    <th class="text-center">Pemesanan</th>
                                    <th class="text-end">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($topRoutes)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($topRoutes as $route): ?>
                                        <tr>
                                            <td>
                                                <strong><?= $route['origin_city'] ?></strong>
                                                <i class="bi bi-arrow-right mx-2"></i>
                                                <strong><?= $route['destination_city'] ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?= $route['total_bookings'] ?></span>
                                            </td>
                                            <td class="text-end">
                                                <strong class="text-success">
                                                    <?= formatRupiah($route['revenue']) ?>
                                                </strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Buses -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.6s;">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="bi bi-bus-front-fill"></i> Bus Terlaris
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Bus</th>
                                    <th class="text-center">Perjalanan</th>
                                    <th class="text-end">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($topBuses)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada data</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($topBuses as $bus): ?>
                                        <tr>
                                            <td>
                                                <strong><?= $bus['bus_number'] ?></strong><br>
                                                <small class="text-muted"><?= $bus['bus_type'] ?></small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-warning text-dark"><?= $bus['total_bookings'] ?></span>
                                            </td>
                                            <td class="text-end">
                                                <strong class="text-success">
                                                    <?= formatRupiah($bus['revenue']) ?>
                                                </strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.7s;">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">
                <i class="bi bi-clipboard-data"></i> Ringkasan Periode
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>Statistik Umum</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="bi bi-check-circle text-success"></i>
                            Total Pemesanan Dikonfirmasi: <strong><?= $overallStats['confirmed_bookings'] ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-x-circle text-danger"></i>
                            Total Pemesanan Dibatalkan: <strong><?= $overallStats['cancelled_bookings'] ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-percent"></i>
                            Tingkat Keberhasilan: 
                            <strong>
                                <?= $overallStats['total_bookings'] > 0 
                                    ? round(($overallStats['confirmed_bookings'] / $overallStats['total_bookings']) * 100, 2) 
                                    : 0 ?>%
                            </strong>
                        </li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Informasi Pendapatan</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="bi bi-cash-stack text-success"></i>
                            Total Pendapatan: <strong class="text-success"><?= formatRupiah($overallStats['total_revenue']) ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-graph-up text-primary"></i>
                            Rata-rata per Transaksi: 
                            <strong>
                                <?= formatRupiah($overallStats['confirmed_bookings'] > 0 
                                    ? $overallStats['total_revenue'] / $overallStats['confirmed_bookings'] 
                                    : 0) ?>
                            </strong>
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-calendar-day text-info"></i>
                            Rata-rata per Hari: 
                            <strong>
                                <?php 
                                $days = (strtotime($endDate) - strtotime($startDate)) / 86400 + 1;
                                echo formatRupiah($days > 0 ? $overallStats['total_revenue'] / $days : 0);
                                ?>
                            </strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Revenue Chart
const ctx = document.getElementById('revenueChart');
const revenueData = <?= json_encode($dailyRevenue) ?>;

const labels = revenueData.map(item => {
    const date = new Date(item.date);
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
});

const revenues = revenueData.map(item => parseFloat(item.revenue) || 0);
const bookings = revenueData.map(item => parseInt(item.bookings) || 0);

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: revenues,
            borderColor: 'rgb(40, 167, 69)',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true,
            yAxisID: 'y'
        }, {
            label: 'Pemesanan',
            data: bookings,
            borderColor: 'rgb(102, 126, 234)',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false,
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.datasetIndex === 0) {
                            label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        } else {
                            label += context.parsed.y + ' pemesanan';
                        }
                        return label;
                    }
                }
            }
        }
    }
});

// Export to Excel (simple CSV)
function exportToExcel() {
    const data = <?= json_encode($topRoutes) ?>;
    let csv = 'Rute,Pemesanan,Pendapatan\n';
    data.forEach(row => {
        csv += `"${row.origin_city} → ${row.destination_city}",${row.total_bookings},${row.revenue}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `laporan_${Date.now()}.csv`;
    a.click();
}
</script>

<?php include '../includes/footer.php'; ?>