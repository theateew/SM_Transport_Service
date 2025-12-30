<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get popular routes
$popularRoutes = fetchAll("
    SELECT r.*, COUNT(b.id) as booking_count
    FROM routes r
    LEFT JOIN schedules s ON r.id = s.route_id
    LEFT JOIN bookings b ON s.id = b.schedule_id
    WHERE r.status = 'active'
    GROUP BY r.id
    ORDER BY booking_count DESC
    LIMIT 6
");

// Get user's recent bookings
$recentBookings = fetchAll("
    SELECT b.*, s.departure_date, s.departure_time,
           r.origin_city, r.destination_city, bu.bus_number,
           p.payment_status
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE b.user_id = " . $_SESSION['user_id'] . "
    ORDER BY b.created_at DESC
    LIMIT 3
");

$pageTitle = 'Beranda';
include '../includes/header.php';
?>

<style>
.hero-section {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.9), rgba(118, 75, 162, 0.9)), 
                url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=1200') center/cover;
    padding: 100px 0;
    color: white;
    border-radius: 0 0 50px 50px;
    margin-top: -20px;
}

.feature-card {
    transition: all 0.3s ease;
    height: 100%;
}

.feature-card:hover {
    transform: translateY(-10px);
}

.route-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 25px;
    border-radius: 20px;
    display: inline-block;
    margin: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.route-badge:hover {
    transform: scale(1.05);
    color: white;
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
}

.promo-card {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    border-radius: 20px;
    padding: 30px;
    position: relative;
    overflow: hidden;
}

.promo-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: rgba(255,255,255,0.1);
    transform: rotate(45deg);
}
</style>

<div class="hero-section fade-in">
    <div class="container text-center">
        <h1 class="display-4 fw-bold mb-4">Selamat Datang, <?= $_SESSION['full_name'] ?>! 👋</h1>
        <p class="lead mb-5">Pesan tiket bus dengan mudah, cepat, dan aman</p>
        
        <!-- Quick Search -->
        <div class="search-card mx-auto" style="max-width: 800px;">
            <form action="search.php" method="GET">
                <div class="row g-3">
                    <div class="col-md-4">
                        <select name="route_id" class="form-select form-select-lg" required>
                            <option value="">Pilih Rute</option>
                            <?php foreach ($popularRoutes as $route): ?>
                                <option value="<?= $route['id'] ?>">
                                    <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="date" class="form-control form-control-lg" 
                               value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-search"></i> Cari Tiket
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="container mt-5">
    <!-- Features -->
    <div class="row mb-5 fade-in" style="animation-delay: 0.2s;">
        <div class="col-md-4 mb-4">
            <div class="card feature-card text-center border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <i class="bi bi-lightning-charge-fill text-warning" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="card-title">Pemesanan Cepat</h5>
                    <p class="card-text text-muted">
                        Proses pemesanan hanya dalam hitungan menit
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card feature-card text-center border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <i class="bi bi-shield-check text-success" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="card-title">Aman & Terpercaya</h5>
                    <p class="card-text text-muted">
                        Transaksi dijamin aman dengan sistem terenkripsi
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card feature-card text-center border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <i class="bi bi-qr-code text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="card-title">E-Ticket</h5>
                    <p class="card-text text-muted">
                        Tiket digital dengan QR Code, tanpa perlu cetak
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Bookings -->
    <?php if (!empty($recentBookings)): ?>
        <div class="row mb-5 fade-in" style="animation-delay: 0.3s;">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="bi bi-clock-history"></i> Pemesanan Terbaru</h3>
                    <a href="history.php" class="btn btn-outline-primary">
                        Lihat Semua <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                
                <div class="row">
                    <?php foreach ($recentBookings as $booking): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="badge bg-primary"><?= $booking['booking_code'] ?></span>
                                        <?php if ($booking['booking_status'] == 'confirmed'): ?>
                                            <span class="badge bg-success">Confirmed</span>
                                        <?php elseif ($booking['booking_status'] == 'pending'): ?>
                                            <span class="badge bg-warning">Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Cancelled</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div>
                                                <strong><?= $booking['origin_city'] ?></strong>
                                            </div>
                                            <i class="bi bi-arrow-right text-primary"></i>
                                            <div>
                                                <strong><?= $booking['destination_city'] ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <p class="mb-2">
                                        <i class="bi bi-calendar"></i> <?= formatTanggal($booking['departure_date']) ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="bi bi-clock"></i> <?= formatWaktu($booking['departure_time']) ?>
                                    </p>
                                    <p class="mb-3">
                                        <i class="bi bi-bus-front"></i> <?= $booking['bus_number'] ?>
                                    </p>
                                    
                                    <?php if ($booking['booking_status'] == 'confirmed'): ?>
                                        <a href="ticket.php?id=<?= $booking['id'] ?>" class="btn btn-primary w-100">
                                            <i class="bi bi-ticket-detailed"></i> Lihat E-Ticket
                                        </a>
                                    <?php elseif ($booking['booking_status'] == 'pending'): ?>
                                        <a href="payment.php?id=<?= $booking['id'] ?>" class="btn btn-warning w-100">
                                            <i class="bi bi-credit-card"></i> Bayar Sekarang
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Popular Routes -->
    <div class="row mb-5 fade-in" style="animation-delay: 0.4s;">
        <div class="col-12">
            <h3 class="mb-4"><i class="bi bi-star-fill text-warning"></i> Rute Populer</h3>
            <div class="text-center">
                <?php foreach ($popularRoutes as $route): ?>
                    <a href="search.php?route_id=<?= $route['id'] ?>&date=<?= date('Y-m-d') ?>" 
                       class="route-badge">
                        <i class="bi bi-geo-alt"></i> 
                        <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                        <span class="badge bg-light text-dark ms-2"><?= $route['booking_count'] ?> trip</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Promo Banner -->
    <div class="row mb-5 fade-in" style="animation-delay: 0.5s;">
        <div class="col-12">
            <div class="promo-card">
                <div class="row align-items-center" style="position: relative; z-index: 1;">
                    <div class="col-md-8">
                        <h2 class="mb-3">🎉 Promo Spesial!</h2>
                        <h4 class="mb-3">Diskon hingga 20% untuk pemesanan pertama</h4>
                        <p class="mb-4">Gunakan kode: <strong>NEWUSER20</strong></p>
                        <a href="search.php" class="btn btn-light btn-lg">
                            Pesan Sekarang <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="col-md-4 text-center">
                        <i class="bi bi-gift" style="font-size: 8rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Cards -->
    <div class="row mb-5 fade-in" style="animation-delay: 0.6s;">
        <div class="col-md-6 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-question-circle text-info"></i> Butuh Bantuan?
                    </h5>
                    <p class="card-text text-muted">
                        Tim customer service kami siap membantu Anda 24/7
                    </p>
                    <a href="#" class="btn btn-outline-info">
                        <i class="bi bi-chat-dots"></i> Hubungi Kami
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-bell text-warning"></i> Notifikasi
                    </h5>
                    <p class="card-text text-muted">
                        Dapatkan update perjalanan dan promo terbaru
                    </p>
                    <a href="#" class="btn btn-outline-warning">
                        <i class="bi bi-gear"></i> Pengaturan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>