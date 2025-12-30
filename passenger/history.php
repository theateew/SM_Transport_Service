<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Build query
$whereClause = "b.user_id = " . $_SESSION['user_id'];

switch ($filter) {
    case 'upcoming':
        $whereClause .= " AND s.departure_date >= CURDATE() AND b.booking_status = 'confirmed'";
        break;
    case 'completed':
        $whereClause .= " AND s.departure_date < CURDATE() AND b.booking_status = 'confirmed'";
        break;
    case 'pending':
        $whereClause .= " AND b.booking_status = 'pending'";
        break;
    case 'cancelled':
        $whereClause .= " AND b.booking_status = 'cancelled'";
        break;
}

// Get bookings
$bookings = fetchAll("
    SELECT b.*, s.departure_date, s.departure_time,
           r.origin_city, r.destination_city,
           bu.bus_number, bu.bus_type,
           se.seat_number,
           t.ticket_code,
           p.payment_status
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats se ON b.seat_id = se.id
    LEFT JOIN tickets t ON b.id = t.booking_id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE $whereClause
    ORDER BY s.departure_date DESC, s.departure_time DESC
");

// Get statistics
$stats = [
    'all' => countRows("SELECT * FROM bookings WHERE user_id = " . $_SESSION['user_id']),
    'upcoming' => countRows("SELECT * FROM bookings b JOIN schedules s ON b.schedule_id = s.id 
                             WHERE b.user_id = " . $_SESSION['user_id'] . " 
                             AND s.departure_date >= CURDATE() AND b.booking_status = 'confirmed'"),
    'pending' => countRows("SELECT * FROM bookings WHERE user_id = " . $_SESSION['user_id'] . " 
                           AND booking_status = 'pending'"),
    'completed' => countRows("SELECT * FROM bookings b JOIN schedules s ON b.schedule_id = s.id 
                             WHERE b.user_id = " . $_SESSION['user_id'] . " 
                             AND s.departure_date < CURDATE() AND b.booking_status = 'confirmed'")
];

$pageTitle = 'Riwayat Pemesanan';
include '../includes/header.php';
?>

<style>
.history-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    color: white;
    margin-top: -20px;
    border-radius: 0 0 30px 30px;
}

.filter-tabs {
    background: white;
    border-radius: 15px;
    padding: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.filter-tab {
    background: transparent;
    border: none;
    padding: 12px 25px;
    border-radius: 10px;
    transition: all 0.3s ease;
    cursor: pointer;
}

.filter-tab:hover {
    background: #f8f9fa;
}

.filter-tab.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.booking-card {
    border: none;
    border-radius: 15px;
    overflow: hidden;
    transition: all 0.3s ease;
    border-left: 5px solid transparent;
}

.booking-card:hover {
    transform: translateX(10px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.booking-card.upcoming {
    border-left-color: #28a745;
}

.booking-card.pending {
    border-left-color: #ffc107;
}

.booking-card.completed {
    border-left-color: #6c757d;
}

.booking-card.cancelled {
    border-left-color: #dc3545;
}

.empty-state {
    padding: 60px 20px;
    text-align: center;
}

.stat-box {
    background: white;
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.stat-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
</style>

<div class="history-header fade-in">
    <div class="container">
        <h2 class="mb-4">
            <i class="bi bi-clock-history"></i> Riwayat Pemesanan
        </h2>
        
        <!-- Statistics -->
        <div class="row g-3">
            <div class="col-md-3">
                <div class="stat-box">
                    <h3 class="text-primary mb-1"><?= $stats['all'] ?></h3>
                    <p class="mb-0 text-muted">Total Pesanan</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <h3 class="text-success mb-1"><?= $stats['upcoming'] ?></h3>
                    <p class="mb-0 text-muted">Akan Datang</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <h3 class="text-warning mb-1"><?= $stats['pending'] ?></h3>
                    <p class="mb-0 text-muted">Belum Bayar</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <h3 class="text-secondary mb-1"><?= $stats['completed'] ?></h3>
                    <p class="mb-0 text-muted">Selesai</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mt-5">
    <!-- Filter Tabs -->
    <div class="filter-tabs mb-4 fade-in">
        <div class="d-flex justify-content-around flex-wrap">
            <a href="?filter=all" class="filter-tab <?= $filter == 'all' ? 'active' : '' ?>">
                <i class="bi bi-list"></i> Semua (<?= $stats['all'] ?>)
            </a>
            <a href="?filter=upcoming" class="filter-tab <?= $filter == 'upcoming' ? 'active' : '' ?>">
                <i class="bi bi-calendar-check"></i> Akan Datang (<?= $stats['upcoming'] ?>)
            </a>
            <a href="?filter=pending" class="filter-tab <?= $filter == 'pending' ? 'active' : '' ?>">
                <i class="bi bi-clock"></i> Belum Bayar (<?= $stats['pending'] ?>)
            </a>
            <a href="?filter=completed" class="filter-tab <?= $filter == 'completed' ? 'active' : '' ?>">
                <i class="bi bi-check-circle"></i> Selesai (<?= $stats['completed'] ?>)
            </a>
            <a href="?filter=cancelled" class="filter-tab <?= $filter == 'cancelled' ? 'active' : '' ?>">
                <i class="bi bi-x-circle"></i> Dibatalkan
            </a>
        </div>
    </div>

    <!-- Bookings List -->
    <?php if (empty($bookings)): ?>
        <div class="empty-state fade-in">
            <i class="bi bi-inbox" style="font-size: 5rem; color: #ddd;"></i>
            <h3 class="mt-4 text-muted">Tidak Ada Pemesanan</h3>
            <p class="text-muted">Belum ada pemesanan untuk kategori ini</p>
            <a href="search.php" class="btn btn-primary btn-lg mt-3">
                <i class="bi bi-plus-circle"></i> Pesan Tiket Sekarang
            </a>
        </div>
    <?php else: ?>
        <?php 
        $animationDelay = 0;
        foreach ($bookings as $booking): 
            // Determine booking class
            $bookingClass = 'completed';
            if ($booking['booking_status'] == 'pending') {
                $bookingClass = 'pending';
            } elseif ($booking['booking_status'] == 'cancelled') {
                $bookingClass = 'cancelled';
            } elseif (strtotime($booking['departure_date']) >= strtotime(date('Y-m-d'))) {
                $bookingClass = 'upcoming';
            }
        ?>
            <div class="card booking-card <?= $bookingClass ?> mb-3 fade-in" 
                 style="animation-delay: <?= $animationDelay ?>s;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <!-- Date & Status -->
                        <div class="col-md-2 text-center border-end">
                            <div class="mb-2">
                                <i class="bi bi-calendar3" style="font-size: 2rem; color: #667eea;"></i>
                            </div>
                            <h5 class="mb-1"><?= date('d', strtotime($booking['departure_date'])) ?></h5>
                            <p class="mb-1 text-muted"><?= date('M Y', strtotime($booking['departure_date'])) ?></p>
                            <small class="text-primary"><?= formatWaktu($booking['departure_time']) ?></small>
                        </div>

                        <!-- Route Info -->
                        <div class="col-md-4 border-end">
                            <div class="mb-2">
                                <span class="badge bg-primary"><?= $booking['booking_code'] ?></span>
                                <?php if ($booking['booking_status'] == 'confirmed'): ?>
                                    <span class="badge bg-success">Confirmed</span>
                                <?php elseif ($booking['booking_status'] == 'pending'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Cancelled</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center mb-2">
                                <div>
                                    <h5 class="mb-0"><?= $booking['origin_city'] ?></h5>
                                </div>
                                <div class="mx-3">
                                    <i class="bi bi-arrow-right text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0"><?= $booking['destination_city'] ?></h5>
                                </div>
                            </div>
                            <p class="mb-0 text-muted">
                                <i class="bi bi-bus-front"></i> <?= $booking['bus_number'] ?> | 
                                <i class="bi bi-person"></i> <?= $booking['passenger_name'] ?>
                            </p>
                        </div>

                        <!-- Details -->
                        <div class="col-md-3 border-end">
                            <p class="mb-2">
                                <strong>Kursi:</strong> 
                                <span class="badge bg-warning text-dark">No. <?= $booking['seat_number'] ?></span>
                            </p>
                            <p class="mb-2">
                                <strong>Harga:</strong> 
                                <span class="text-success fw-bold"><?= formatRupiah($booking['total_price']) ?></span>
                            </p>
                            <p class="mb-0">
                                <small class="text-muted">
                                    Dipesan: <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                                </small>
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="col-md-3 text-center">
                            <?php if ($booking['booking_status'] == 'pending'): ?>
                                <a href="payment.php?id=<?= $booking['id'] ?>" 
                                   class="btn btn-warning w-100 mb-2">
                                    <i class="bi bi-credit-card"></i> Bayar
                                </a>
                                <button class="btn btn-outline-danger w-100 btn-sm"
                                        onclick="cancelBooking(<?= $booking['id'] ?>)">
                                    <i class="bi bi-x-circle"></i> Batalkan
                                </button>
                            <?php elseif ($booking['booking_status'] == 'confirmed'): ?>
                                <a href="ticket.php?id=<?= $booking['id'] ?>" 
                                   class="btn btn-success w-100 mb-2">
                                    <i class="bi bi-ticket-detailed"></i> Lihat E-Ticket
                                </a>
                                <?php if (strtotime($booking['departure_date']) >= strtotime(date('Y-m-d'))): ?>
                                    <button class="btn btn-outline-danger w-100 btn-sm"
                                            onclick="cancelBooking(<?= $booking['id'] ?>)">
                                        <i class="bi bi-x-circle"></i> Batalkan
                                    </button>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>
                                    <i class="bi bi-x-circle"></i> Dibatalkan
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php 
            $animationDelay += 0.1;
        endforeach; 
        ?>
    <?php endif; ?>

    <!-- Help Section -->
    <div class="row mt-5 mb-5">
        <div class="col-md-6 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <i class="bi bi-question-circle-fill text-info" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">Butuh Bantuan?</h5>
                    <p class="text-muted">Hubungi customer service kami</p>
                    <a href="#" class="btn btn-info">
                        <i class="bi bi-chat-dots"></i> Live Chat
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <i class="bi bi-search text-primary" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">Cari Tiket Lagi?</h5>
                    <p class="text-muted">Pesan tiket untuk perjalanan berikutnya</p>
                    <a href="search.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Pesan Tiket
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cancelBooking(bookingId) {
    if (confirm('Apakah Anda yakin ingin membatalkan pemesanan ini?')) {
        window.location.href = 'cancel-booking.php?id=' + bookingId;
    }
}
</script>

<?php include '../includes/footer.php'; ?>