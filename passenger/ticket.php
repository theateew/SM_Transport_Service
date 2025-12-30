<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get booking and ticket details
if (!isset($_GET['id'])) {
    redirect('history.php');
}

$booking_id = (int)$_GET['id'];

$booking = fetchOne("
    SELECT b.*, s.departure_date, s.departure_time,
           r.origin_city, r.destination_city, r.distance_km, r.estimated_duration,
           bu.bus_number, bu.bus_type, bu.facilities,
           se.seat_number,
           t.ticket_code, t.qr_code, t.is_used, t.used_at,
           p.payment_status, p.payment_method
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats se ON b.seat_id = se.id
    LEFT JOIN tickets t ON b.id = t.booking_id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE b.id = $booking_id AND b.user_id = " . $_SESSION['user_id']
);

if (!$booking) {
    setAlert('danger', 'Tiket tidak ditemukan!');
    redirect('history.php');
}

$pageTitle = 'E-Ticket';
include '../includes/header.php';
?>

<style>
.ticket-container {
    max-width: 800px;
    margin: 0 auto;
}

.ticket-card {
    background: white;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    position: relative;
}

.ticket-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 30px;
    position: relative;
    overflow: hidden;
}

.ticket-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 300%;
    height: 300%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
}

.ticket-body {
    padding: 30px;
    position: relative;
}

.perforation {
    height: 20px;
    background: linear-gradient(to right, #f5f5f5 50%, white 50%);
    background-size: 20px 100%;
    position: relative;
}

.perforation::before,
.perforation::after {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    background: #f5f5f5;
    border-radius: 50%;
}

.perforation::before {
    left: -10px;
    top: 0;
}

.perforation::after {
    right: -10px;
    top: 0;
}

.route-visual {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    padding: 30px 0;
    position: relative;
}

.route-point {
    text-align: center;
    flex: 1;
}

.route-line {
    flex: 0 0 100px;
    height: 2px;
    background: linear-gradient(to right, #667eea 0%, #764ba2 100%);
    position: relative;
}

.route-line::after {
    content: '✈';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(90deg);
    font-size: 1.5rem;
    color: #667eea;
}

.qr-container {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 15px;
    margin: 20px 0;
}

.status-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    padding: 10px 20px;
    border-radius: 25px;
    font-weight: 600;
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
}

@media print {
    .no-print {
        display: none;
    }
    
    .ticket-card {
        box-shadow: none;
    }
}
</style>

<div class="container mt-5 mb-5">
    <div class="ticket-container fade-in">
        
        <!-- Action Buttons -->
        <div class="text-center mb-4 no-print">
            <?php if ($booking['booking_status'] == 'confirmed' && !$booking['is_used']): ?>
                <button onclick="window.print()" class="btn btn-primary btn-lg me-2">
                    <i class="bi bi-printer"></i> Cetak Tiket
                </button>
                <button onclick="downloadTicket()" class="btn btn-success btn-lg me-2">
                    <i class="bi bi-download"></i> Download
                </button>
                <a href="history.php" class="btn btn-outline-secondary btn-lg">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            <?php endif; ?>
        </div>

        <!-- Ticket -->
        <div class="ticket-card">
            <!-- Header -->
            <div class="ticket-header">
                <?php if ($booking['is_used']): ?>
                    <div class="status-badge bg-secondary">SUDAH DIGUNAKAN</div>
                <?php elseif ($booking['booking_status'] == 'confirmed'): ?>
                    <div class="status-badge bg-success">AKTIF</div>
                <?php elseif ($booking['booking_status'] == 'pending'): ?>
                    <div class="status-badge bg-warning text-dark">BELUM BAYAR</div>
                <?php else: ?>
                    <div class="status-badge bg-danger">DIBATALKAN</div>
                <?php endif; ?>

                <div style="position: relative; z-index: 1;">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-2">
                                <i class="bi bi-bus-front-fill"></i> E-TICKET BUS
                            </h2>
                            <p class="mb-0 opacity-75">Bus Ticketing System</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="h3 mb-0"><?= $booking['booking_code'] ?></div>
                            <small>Kode Booking</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="perforation"></div>

            <!-- Body -->
            <div class="ticket-body">
                <!-- Route Visualization -->
                <div class="route-visual">
                    <div class="route-point">
                        <h2 class="mb-2"><?= $booking['origin_city'] ?></h2>
                        <p class="text-muted mb-0">Keberangkatan</p>
                        <h3 class="text-primary mt-2"><?= formatWaktu($booking['departure_time']) ?></h3>
                        <p class="text-muted"><?= formatTanggal($booking['departure_date']) ?></p>
                    </div>
                    
                    <div class="route-line"></div>
                    
                    <div class="route-point">
                        <h2 class="mb-2"><?= $booking['destination_city'] ?></h2>
                        <p class="text-muted mb-0">Tujuan</p>
                        <p class="mt-3 mb-0">
                            <i class="bi bi-clock"></i> <?= $booking['estimated_duration'] ?>
                        </p>
                        <p class="text-muted"><?= $booking['distance_km'] ?> km</p>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Passenger Details -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 class="mb-3"><i class="bi bi-person-fill text-primary"></i> Detail Penumpang</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td width="40%">Nama</td>
                                <td><strong><?= $booking['passenger_name'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>No. HP</td>
                                <td><strong><?= $booking['passenger_phone'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Email</td>
                                <td><strong><?= $booking['passenger_email'] ?></strong></td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h5 class="mb-3"><i class="bi bi-bus-front text-success"></i> Detail Perjalanan</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td width="40%">Bus</td>
                                <td><strong><?= $booking['bus_number'] ?></strong></td>
                            </tr>
                            <tr>
                                <td>Tipe</td>
                                <td><span class="badge bg-secondary"><?= $booking['bus_type'] ?></span></td>
                            </tr>
                            <tr>
                                <td>Kursi</td>
                                <td><span class="badge bg-warning text-dark">No. <?= $booking['seat_number'] ?></span></td>
                            </tr>
                            <tr>
                                <td>Harga</td>
                                <td><strong class="text-success"><?= formatRupiah($booking['total_price']) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Facilities -->
                <?php if ($booking['facilities']): ?>
                    <div class="mb-4">
                        <h6><i class="bi bi-star-fill text-warning"></i> Fasilitas Bus</h6>
                        <div>
                            <?php 
                            $facilities = explode(',', $booking['facilities']);
                            foreach ($facilities as $facility): 
                                if (trim($facility)):
                            ?>
                                <span class="badge bg-light text-dark me-2 mb-2">
                                    <i class="bi bi-check-circle text-success"></i> <?= trim($facility) ?>
                                </span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

                <hr class="my-4">

                <!-- QR Code -->
                <?php if ($booking['booking_status'] == 'confirmed'): ?>
                    <div class="qr-container">
                        <h5 class="mb-3">Scan QR Code saat Check-in</h5>
                        <img src="<?= generateQRCode($booking['ticket_code']) ?>" 
                             alt="QR Code" style="max-width: 250px;">
                        <div class="mt-3">
                            <strong>Kode Tiket</strong><br>
                            <h4 class="text-primary mb-0"><?= $booking['ticket_code'] ?></h4>
                        </div>
                    </div>

                    <?php if ($booking['is_used']): ?>
                        <div class="alert alert-secondary text-center">
                            <i class="bi bi-check-circle-fill"></i>
                            Tiket telah digunakan pada <?= date('d/m/Y H:i', strtotime($booking['used_at'])) ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($booking['booking_status'] == 'pending'): ?>
                    <div class="alert alert-warning text-center">
                        <h5><i class="bi bi-exclamation-triangle"></i> Pembayaran Belum Selesai</h5>
                        <p>Silakan selesaikan pembayaran untuk mendapatkan e-ticket</p>
                        <a href="payment.php?id=<?= $booking_id ?>" class="btn btn-warning">
                            <i class="bi bi-credit-card"></i> Bayar Sekarang
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Important Info -->
                <div class="alert alert-info mt-4">
                    <h6><i class="bi bi-info-circle"></i> Informasi Penting</h6>
                    <ul class="mb-0 small">
                        <li>Harap datang minimal <strong>30 menit</strong> sebelum keberangkatan</li>
                        <li>Tunjukkan e-ticket atau QR Code ini saat check-in</li>
                        <li>Simpan e-ticket ini dengan baik sampai perjalanan selesai</li>
                        <li>Bagasi maksimal <strong>20kg</strong> per penumpang</li>
                        <li>Untuk pembatalan, hubungi customer service minimal 6 jam sebelum keberangkatan</li>
                    </ul>
                </div>

                <!-- Footer -->
                <div class="text-center mt-4 pt-4 border-top">
                    <p class="text-muted mb-0">
                        <i class="bi bi-envelope"></i> info@busticket.com | 
                        <i class="bi bi-telephone"></i> (021) 123-4567
                    </p>
                    <p class="text-muted small mb-0 mt-2">
                        Terima kasih telah menggunakan layanan kami. Selamat jalan! 🚌
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function downloadTicket() {
    window.print();
}
</script>

<?php include '../includes/footer.php'; ?>