<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle verification
if (isset($_POST['verify_payment'])) {
    $payment_id = (int)$_POST['payment_id'];
    $booking_id = (int)$_POST['booking_id'];
    $action = $_POST['action']; // approve or reject
    
    if ($action == 'approve') {
        // Update payment status
        query("UPDATE payments SET 
               payment_status = 'success', 
               verified_by = " . $_SESSION['user_id'] . ",
               verified_at = NOW() 
               WHERE id = $payment_id");
        
        // Update booking status
        query("UPDATE bookings SET booking_status = 'confirmed' WHERE id = $booking_id");
        
        // Update seat status
        $booking = fetchOne("SELECT seat_id FROM bookings WHERE id = $booking_id");
        query("UPDATE seats SET status = 'sold' WHERE id = " . $booking['seat_id']);
        
        // Generate ticket if not exists
        $existingTicket = fetchOne("SELECT id FROM tickets WHERE booking_id = $booking_id");
        if (!$existingTicket) {
            $ticket_code = generateTicketCode();
            query("INSERT INTO tickets (booking_id, ticket_code, qr_code) 
                   VALUES ($booking_id, '$ticket_code', '$ticket_code')");
        }
        
        setAlert('success', 'Pembayaran berhasil diverifikasi');
    } else {
        // Reject payment
        query("UPDATE payments SET 
               payment_status = 'failed',
               verified_by = " . $_SESSION['user_id'] . ",
               verified_at = NOW() 
               WHERE id = $payment_id");
        
        setAlert('info', 'Pembayaran ditolak');
    }
    
    redirect('payments.php');
}

// Get pending payments
$pendingPayments = fetchAll("
    SELECT p.*, b.booking_code, b.passenger_name, b.passenger_phone,
           s.departure_date, s.departure_time,
           r.origin_city, r.destination_city,
           bu.bus_number
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    WHERE p.payment_status = 'pending'
    ORDER BY p.created_at ASC
");

// Get recent verified payments
$verifiedPayments = fetchAll("
    SELECT p.*, b.booking_code, b.passenger_name,
           u.full_name as verified_by_name
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    LEFT JOIN users u ON p.verified_by = u.id
    WHERE p.payment_status IN ('success', 'failed')
    ORDER BY p.verified_at DESC
    LIMIT 20
");

// Get statistics
$stats = [
    'pending' => countRows("SELECT * FROM payments WHERE payment_status = 'pending'"),
    'success' => countRows("SELECT * FROM payments WHERE payment_status = 'success'"),
    'failed' => countRows("SELECT * FROM payments WHERE payment_status = 'failed'"),
    'total_revenue' => fetchOne("SELECT SUM(payment_amount) as total FROM payments WHERE payment_status = 'success'")['total'] ?? 0
];

$pageTitle = 'Verifikasi Pembayaran';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-credit-card-2-back"></i> Verifikasi Pembayaran
            </h2>
        </div>
    </div>

    <?php showAlert(); ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Menunggu Verifikasi</h6>
                            <h3 class="text-warning"><?= $stats['pending'] ?></h3>
                        </div>
                        <i class="bi bi-clock-history text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Terverifikasi</h6>
                            <h3 class="text-success"><?= $stats['success'] ?></h3>
                        </div>
                        <i class="bi bi-check-circle text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Ditolak</h6>
                            <h3 class="text-danger"><?= $stats['failed'] ?></h3>
                        </div>
                        <i class="bi bi-x-circle text-danger" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.3s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Total Pendapatan</h6>
                            <h3 class="text-success"><?= formatRupiah($stats['total_revenue']) ?></h3>
                        </div>
                        <i class="bi bi-cash-stack text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Payments -->
    <div class="card border-0 shadow-sm mb-4 fade-in" style="animation-delay: 0.4s;">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">
                <i class="bi bi-hourglass-split"></i> Menunggu Verifikasi (<?= count($pendingPayments) ?>)
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($pendingPayments)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle" style="font-size: 3rem;"></i>
                    <p class="mt-3">Tidak ada pembayaran yang menunggu verifikasi</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($pendingPayments as $payment): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card border-warning">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h6><strong><?= $payment['passenger_name'] ?></strong></h6>
                                            <p class="mb-1">
                                                <span class="badge bg-primary"><?= $payment['booking_code'] ?></span>
                                            </p>
                                            <p class="mb-1">
                                                <i class="bi bi-telephone"></i> <?= $payment['passenger_phone'] ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="bi bi-geo-alt"></i>
                                                <?= $payment['origin_city'] ?> → <?= $payment['destination_city'] ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="bi bi-calendar"></i> <?= formatTanggal($payment['departure_date']) ?>
                                                <i class="bi bi-clock ms-2"></i> <?= formatWaktu($payment['departure_time']) ?>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Metode:</strong> <?= ucfirst($payment['payment_method']) ?>
                                            </p>
                                            <p class="mb-0">
                                                <strong class="text-success">
                                                    <?= formatRupiah($payment['payment_amount']) ?>
                                                </strong>
                                            </p>
                                            <small class="text-muted">
                                                Disubmit: <?= date('d/m/Y H:i', strtotime($payment['created_at'])) ?>
                                            </small>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <?php if ($payment['payment_proof']): ?>
                                                <a href="../uploads/payments/<?= $payment['payment_proof'] ?>" 
                                                   target="_blank" class="d-block mb-2">
                                                    <img src="../uploads/payments/<?= $payment['payment_proof'] ?>" 
                                                         class="img-fluid rounded" 
                                                         style="max-height: 150px; object-fit: cover;"
                                                         alt="Bukti Pembayaran">
                                                </a>
                                                <small class="d-block mb-3 text-muted">Klik untuk memperbesar</small>
                                            <?php else: ?>
                                                <div class="alert alert-info">
                                                    <i class="bi bi-info-circle"></i>
                                                    Bayar di loket
                                                </div>
                                            <?php endif; ?>
                                            
                                            <form method="POST">
                                                <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">
                                                <input type="hidden" name="booking_id" value="<?= $payment['booking_id'] ?>">
                                                <button type="submit" name="verify_payment" value="1" 
                                                        class="btn btn-success btn-sm w-100 mb-2"
                                                        onclick="this.form.action.value='approve'; return confirm('Verifikasi pembayaran ini?')">
                                                    <i class="bi bi-check-circle"></i> Verifikasi
                                                </button>
                                                <input type="hidden" name="action" value="">
                                                <button type="button" class="btn btn-danger btn-sm w-100"
                                                        onclick="if(confirm('Tolak pembayaran ini?')) { this.form.action.value='reject'; this.form.submit(); }">
                                                    <i class="bi bi-x-circle"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Verified Payments History -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.5s;">
        <div class="card-header bg-white">
            <h5 class="mb-0">
                <i class="bi bi-clock-history"></i> Riwayat Verifikasi Terakhir
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode Booking</th>
                            <th>Penumpang</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Diverifikasi Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($verifiedPayments)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada riwayat</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($verifiedPayments as $payment): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($payment['verified_at'])) ?></td>
                                    <td><span class="badge bg-primary"><?= $payment['booking_code'] ?></span></td>
                                    <td><?= $payment['passenger_name'] ?></td>
                                    <td><?= ucfirst($payment['payment_method']) ?></td>
                                    <td><strong><?= formatRupiah($payment['payment_amount']) ?></strong></td>
                                    <td>
                                        <?php if ($payment['payment_status'] == 'success'): ?>
                                            <span class="badge bg-success">Verified</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $payment['verified_by_name'] ?? '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>