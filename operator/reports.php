<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['operator']);

// Get date filter
$reportDate = $_GET['date'] ?? date('Y-m-d');

// Get operator's sales for the day
$sales = fetchAll("
    SELECT b.*, s.departure_date, s.departure_time,
           r.origin_city, r.destination_city,
           bu.bus_number, se.seat_number,
           p.payment_method, p.payment_amount
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats se ON b.seat_id = se.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE b.booked_by = " . $_SESSION['user_id'] . "
    AND DATE(b.created_at) = '$reportDate'
    AND b.booking_type = 'offline'
    ORDER BY b.created_at DESC
");

// Calculate statistics
$totalSales = count($sales);
$totalRevenue = array_sum(array_column($sales, 'total_price'));
$paymentMethods = [];
foreach ($sales as $sale) {
    $method = $sale['payment_method'] ?? 'cash';
    $paymentMethods[$method] = ($paymentMethods[$method] ?? 0) + 1;
}

$pageTitle = 'Laporan Harian';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="fade-in">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan Transaksi Harian
            </h2>
        </div>
        <div class="col-md-6 text-end">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="card border-0 shadow-sm mb-4 fade-in">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Pilih Tanggal</label>
                    <input type="date" name="date" class="form-control" 
                           value="<?= $reportDate ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Tampilkan
                    </button>
                </div>
                <div class="col-md-6 text-end">
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-calendar3"></i>
                        <strong>Tanggal:</strong> <?= formatTanggal($reportDate) ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm fade-in">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Tiket Terjual</h6>
                            <h2 class="text-primary"><?= $totalSales ?></h2>
                            <small class="text-muted">Transaksi loket</small>
                        </div>
                        <i class="bi bi-ticket-perforated" style="font-size: 3rem; color: #667eea; opacity: 0.2;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Pendapatan</h6>
                            <h2 class="text-success"><?= formatRupiah($totalRevenue) ?></h2>
                            <small class="text-muted">Penjualan hari ini</small>
                        </div>
                        <i class="bi bi-cash-stack" style="font-size: 3rem; color: #28a745; opacity: 0.2;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Rata-rata per Tiket</h6>
                            <h2 class="text-info">
                                <?= formatRupiah($totalSales > 0 ? $totalRevenue / $totalSales : 0) ?>
                            </h2>
                            <small class="text-muted">Harga rata-rata</small>
                        </div>
                        <i class="bi bi-graph-up" style="font-size: 3rem; color: #17a2b8; opacity: 0.2;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <?php if (!empty($paymentMethods)): ?>
        <div class="card border-0 shadow-sm mb-4 fade-in" style="animation-delay: 0.3s;">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-wallet2"></i> Metode Pembayaran
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($paymentMethods as $method => $count): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h3 class="text-primary"><?= $count ?></h3>
                                    <p class="mb-0"><?= ucfirst($method) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Detailed Transactions -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.4s;">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="bi bi-list-ul"></i> Detail Transaksi
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($sales)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-3">Tidak ada transaksi pada tanggal ini</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Waktu</th>
                                <th>Kode Booking</th>
                                <th>Penumpang</th>
                                <th>Rute</th>
                                <th>Jadwal</th>
                                <th>Bus</th>
                                <th>Kursi</th>
                                <th>Pembayaran</th>
                                <th>Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($sales as $sale): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= date('H:i', strtotime($sale['created_at'])) ?></td>
                                    <td><span class="badge bg-primary"><?= $sale['booking_code'] ?></span></td>
                                    <td>
                                        <strong><?= $sale['passenger_name'] ?></strong><br>
                                        <small class="text-muted"><?= $sale['passenger_phone'] ?></small>
                                    </td>
                                    <td>
                                        <?= $sale['origin_city'] ?><br>
                                        <i class="bi bi-arrow-down"></i><br>
                                        <?= $sale['destination_city'] ?>
                                    </td>
                                    <td>
                                        <?= formatTanggal($sale['departure_date']) ?><br>
                                        <small><?= formatWaktu($sale['departure_time']) ?></small>
                                    </td>
                                    <td><?= $sale['bus_number'] ?></td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            No. <?= $sale['seat_number'] ?>
                                        </span>
                                    </td>
                                    <td><?= ucfirst($sale['payment_method'] ?? 'cash') ?></td>
                                    <td>
                                        <strong class="text-success">
                                            <?= formatRupiah($sale['total_price']) ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="9" class="text-end">TOTAL:</th>
                                <th>
                                    <strong class="text-success">
                                        <?= formatRupiah($totalRevenue) ?>
                                    </strong>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Report Footer -->
    <div class="card border-0 shadow-sm mt-4 mb-4 fade-in no-print" style="animation-delay: 0.5s;">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Petugas:</strong> <?= $_SESSION['full_name'] ?></p>
                    <p class="mb-0"><strong>Tanggal Cetak:</strong> <?= date('d/m/Y H:i') ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-1 text-muted">
                        <i class="bi bi-info-circle"></i>
                        Laporan ini dibuat secara otomatis oleh sistem
                    </p>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="bi bi-printer"></i> Cetak Laporan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>