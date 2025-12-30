<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

$stats = getDashboardStats();

// Get today's schedules
$schedules = fetchAll("
    SELECT s.*, b.bus_number, b.bus_type, 
           r.origin_city, r.destination_city
    FROM schedules s
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    WHERE s.departure_date = CURDATE()
    AND s.status != 'cancelled'
    ORDER BY s.departure_time ASC
    LIMIT 5
");

// Get recent bookings
$bookings = fetchAll("
    SELECT b.*, u.full_name, s.departure_date, s.departure_time,
           r.origin_city, r.destination_city
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    ORDER BY b.created_at DESC
    LIMIT 10
");

$pageTitle = 'Dashboard';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-speedometer2"></i> Dashboard Admin</h2>
            <p class="text-muted">Selamat datang, <?= $_SESSION['full_name'] ?>!</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Pemesanan Hari Ini</h6>
                            <h2><?= $stats['bookings_today'] ?></h2>
                        </div>
                        <i class="bi bi-ticket-perforated" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Penumpang Hari Ini</h6>
                            <h2><?= $stats['passengers_today'] ?></h2>
                        </div>
                        <i class="bi bi-people" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Armada Aktif</h6>
                            <h2><?= $stats['active_buses'] ?></h2>
                        </div>
                        <i class="bi bi-bus-front" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Pendapatan Hari Ini</h6>
                            <h2><?= formatRupiah($stats['revenue_today']) ?></h2>
                        </div>
                        <i class="bi bi-cash-stack" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Schedules -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Jadwal Hari Ini</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($schedules)): ?>
                        <p class="text-center text-muted">Tidak ada jadwal hari ini</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Jam</th>
                                        <th>Rute</th>
                                        <th>Bus</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($schedules as $schedule): ?>
                                        <tr>
                                            <td><?= formatWaktu($schedule['departure_time']) ?></td>
                                            <td>
                                                <small><?= $schedule['origin_city'] ?></small><br>
                                                <i class="bi bi-arrow-down"></i><br>
                                                <small><?= $schedule['destination_city'] ?></small>
                                            </td>
                                            <td><?= $schedule['bus_number'] ?></td>
                                            <td>
                                                <?php if ($schedule['status'] == 'available'): ?>
                                                    <span class="badge bg-success">Tersedia</span>
                                                <?php elseif ($schedule['status'] == 'full'): ?>
                                                    <span class="badge bg-danger">Penuh</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><?= ucfirst($schedule['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-cart-check"></i> Pemesanan Terbaru</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <p class="text-center text-muted">Belum ada pemesanan</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Penumpang</th>
                                        <th>Rute</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><small><?= $booking['booking_code'] ?></small></td>
                                            <td><?= $booking['passenger_name'] ?></td>
                                            <td>
                                                <small><?= $booking['origin_city'] ?> → <?= $booking['destination_city'] ?></small>
                                            </td>
                                            <td>
                                                <?php if ($booking['booking_status'] == 'confirmed'): ?>
                                                    <span class="badge bg-success">Confirmed</span>
                                                <?php elseif ($booking['booking_status'] == 'pending'): ?>
                                                    <span class="badge bg-warning">Pending</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Cancelled</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="buses.php" class="btn btn-outline-primary w-100">
                                <i class="bi bi-bus-front"></i><br>
                                Kelola Bus
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="routes.php" class="btn btn-outline-success w-100">
                                <i class="bi bi-signpost-2"></i><br>
                                Kelola Rute
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="schedules.php" class="btn btn-outline-warning w-100">
                                <i class="bi bi-calendar-check"></i><br>
                                Kelola Jadwal
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="reports.php" class="btn btn-outline-info w-100">
                                <i class="bi bi-file-earmark-bar-graph"></i><br>
                                Lihat Laporan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>