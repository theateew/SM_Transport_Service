<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['operator']);

// Get today's statistics
$today = date('Y-m-d');

$todaySchedules = fetchAll("
    SELECT s.*, b.bus_number, b.bus_type, r.origin_city, r.destination_city
    FROM schedules s
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    WHERE s.departure_date = '$today'
    AND s.status != 'cancelled'
    ORDER BY s.departure_time ASC
");

$todaySales = fetchOne("
    SELECT COUNT(*) as total, SUM(b.total_price) as revenue
    FROM bookings b
    WHERE DATE(b.created_at) = '$today'
    AND b.booking_type = 'offline'
    AND b.booked_by = " . $_SESSION['user_id']
);

$recentBookings = fetchAll("
    SELECT b.*, s.departure_date, s.departure_time, r.origin_city, r.destination_city,
           bu.bus_number, st.seat_number
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats st ON b.seat_id = st.id
    WHERE b.booked_by = " . $_SESSION['user_id'] . "
    ORDER BY b.created_at DESC
    LIMIT 10
");

$pageTitle = 'Dashboard Operator';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-speedometer2"></i> Dashboard Petugas Loket
            </h2>
            <p class="text-muted">Selamat datang, <?= $_SESSION['full_name'] ?>! 👋</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3 fade-in" style="animation-delay: 0.1s;">
            <div class="card stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div style="position: relative; z-index: 1;">
                            <h6 class="text-white-50 mb-2">Tiket Terjual Hari Ini</h6>
                            <h2 class="mb-0"><?= $todaySales['total'] ?? 0 ?></h2>
                        </div>
                        <div style="position: relative; z-index: 1;">
                            <i class="bi bi-ticket-perforated" style="font-size: 4rem; opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3 fade-in" style="animation-delay: 0.2s;">
            <div class="card stat-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div style="position: relative; z-index: 1;">
                            <h6 class="text-white-50 mb-2">Pendapatan Hari Ini</h6>
                            <h2 class="mb-0"><?= formatRupiah($todaySales['revenue'] ?? 0) ?></h2>
                        </div>
                        <div style="position: relative; z-index: 1;">
                            <i class="bi bi-cash-stack" style="font-size: 4rem; opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3 fade-in" style="animation-delay: 0.3s;">
            <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div style="position: relative; z-index: 1;">
                            <h6 class="text-white-50 mb-2">Jadwal Hari Ini</h6>
                            <h2 class="mb-0"><?= count($todaySchedules) ?></h2>
                        </div>
                        <div style="position: relative; z-index: 1;">
                            <i class="bi bi-calendar-check" style="font-size: 4rem; opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card fade-in" style="animation-delay: 0.4s;">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-lightning-fill text-warning"></i> Aksi Cepat
                    </h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="sell-ticket.php" class="btn btn-lg btn-primary w-100">
                                <i class="bi bi-cart-plus fs-3"></i><br>
                                <span class="mt-2 d-block">Jual Tiket</span>
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="validate-ticket.php" class="btn btn-lg btn-success w-100">
                                <i class="bi bi-qr-code-scan fs-3"></i><br>
                                <span class="mt-2 d-block">Validasi Tiket</span>
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="reports.php" class="btn btn-lg btn-info w-100">
                                <i class="bi bi-file-earmark-bar-graph fs-3"></i><br>
                                <span class="mt-2 d-block">Laporan Harian</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Today's Schedules -->
        <div class="col-md-6 mb-4">
            <div class="card fade-in" style="animation-delay: 0.5s;">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-calendar-event"></i> Jadwal Keberangkatan Hari Ini
                    </h5>
                </div>
                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                    <?php if (empty($todaySchedules)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x" style="font-size: 3rem;"></i>
                            <p class="mt-3">Tidak ada jadwal hari ini</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($todaySchedules as $schedule): ?>
                                <div class="timeline-item">
                                    <div class="route-card">
                                        <div class="row align-items-center">
                                            <div class="col-3">
                                                <div class="text-center">
                                                    <h4 class="text-primary mb-0">
                                                        <?= formatWaktu($schedule['departure_time']) ?>
                                                    </h4>
                                                    <small class="text-muted"><?= $schedule['bus_number'] ?></small>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="d-flex align-items-center">
                                                    <div class="text-center flex-grow-1">
                                                        <strong><?= $schedule['origin_city'] ?></strong>
                                                    </div>
                                                    <div class="mx-2">
                                                        <i class="bi bi-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="text-center flex-grow-1">
                                                        <strong><?= $schedule['destination_city'] ?></strong>
                                                    </div>
                                                </div>
                                                <div class="text-center mt-2">
                                                    <span class="badge bg-secondary"><?= $schedule['bus_type'] ?></span>
                                                </div>
                                            </div>
                                            <div class="col-3 text-end">
                                                <div class="mb-2">
                                                    <strong class="text-success"><?= formatRupiah($schedule['price']) ?></strong>
                                                </div>
                                                <small class="text-muted">
                                                    <?= $schedule['available_seats'] ?> kursi tersisa
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="col-md-6 mb-4">
            <div class="card fade-in" style="animation-delay: 0.6s;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-receipt"></i> Transaksi Terbaru
                    </h5>
                </div>
                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                    <?php if (empty($recentBookings)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                            <p class="mt-3">Belum ada transaksi</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($recentBookings as $booking): ?>
                                <div class="list-group-item border-0 mb-2" style="border-left: 4px solid #28a745 !important; border-radius: 10px;">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= $booking['passenger_name'] ?></h6>
                                            <p class="mb-1 text-muted">
                                                <small>
                                                    <i class="bi bi-geo-alt"></i>
                                                    <?= $booking['origin_city'] ?> → <?= $booking['destination_city'] ?>
                                                </small>
                                            </p>
                                            <p class="mb-1">
                                                <span class="badge bg-primary"><?= $booking['booking_code'] ?></span>
                                                <span class="badge bg-secondary">Kursi <?= $booking['seat_number'] ?></span>
                                            </p>
                                        </div>
                                        <div class="text-end">
                                            <strong class="text-success d-block">
                                                <?= formatRupiah($booking['total_price']) ?>
                                            </strong>
                                            <small class="text-muted">
                                                <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>