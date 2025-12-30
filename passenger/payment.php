<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get booking details
if (!isset($_GET['id'])) {
    redirect('history.php');
}

$booking_id = (int)$_GET['id'];

$booking = fetchOne("
    SELECT b.*, s.departure_date, s.departure_time, s.price,
           r.origin_city, r.destination_city,
           bu.bus_number, bu.bus_type,
           se.seat_number,
           p.payment_status, p.payment_method, p.payment_proof
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats se ON b.seat_id = se.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE b.id = $booking_id AND b.user_id = " . $_SESSION['user_id']
);

if (!$booking) {
    setAlert('danger', 'Booking tidak ditemukan!');
    redirect('history.php');
}

// Process payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_payment'])) {
    $payment_method = escape($_POST['payment_method']);
    $payment_proof = '';
    
    // Upload payment proof if transfer/ewallet
    if ($payment_method != 'cash' && isset($_FILES['payment_proof']) && $_FILES['payment_proof']['size'] > 0) {
        $upload = uploadFile($_FILES['payment_proof'], '../uploads/payments/');
        
        if ($upload['success']) {
            $payment_proof = $upload['filename'];
        } else {
            setAlert('danger', $upload['message']);
            redirect('payment.php?id=' . $booking_id);
        }
    }
    
    // Check if payment exists
    $existingPayment = fetchOne("SELECT id FROM payments WHERE booking_id = $booking_id");
    
    if ($existingPayment) {
        // Update payment
        $sql = "UPDATE payments SET 
                payment_method = '$payment_method',
                payment_proof = '$payment_proof',
                payment_date = NOW()
                WHERE booking_id = $booking_id";
    } else {
        // Insert new payment
        $sql = "INSERT INTO payments (booking_id, payment_method, payment_amount, payment_proof, payment_date) 
                VALUES ($booking_id, '$payment_method', " . $booking['total_price'] . ", '$payment_proof', NOW())";
    }
    
    if (query($sql)) {
        // Generate ticket code
        $ticket_code = generateTicketCode();
        
        // Check if ticket exists
        $existingTicket = fetchOne("SELECT id FROM tickets WHERE booking_id = $booking_id");
        
        if (!$existingTicket) {
            // Create ticket
            query("INSERT INTO tickets (booking_id, ticket_code, qr_code) 
                   VALUES ($booking_id, '$ticket_code', '$ticket_code')");
        }
        
        // Update booking status for cash payment
        if ($payment_method == 'cash') {
            query("UPDATE bookings SET booking_status = 'confirmed' WHERE id = $booking_id");
            query("UPDATE payments SET payment_status = 'success' WHERE booking_id = $booking_id");
            query("UPDATE seats SET status = 'sold' WHERE id = " . $booking['seat_id']);
        }
        
        setAlert('success', 'Pembayaran berhasil disubmit! ' . 
                ($payment_method == 'cash' ? 'Silakan bayar di loket.' : 'Menunggu verifikasi admin.'));
        redirect('ticket.php?id=' . $booking_id);
    }
}

$pageTitle = 'Pembayaran';
include '../includes/header.php';
?>

<style>
.payment-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px 0;
    color: white;
    margin-top: -20px;
    border-radius: 0 0 20px 20px;
}

.payment-method-card {
    border: 2px solid #e0e0e0;
    border-radius: 15px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.payment-method-card:hover {
    border-color: #667eea;
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
}

.payment-method-card.active {
    border-color: #667eea;
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
}

.payment-method-card.active::after {
    content: '✓';
    position: absolute;
    top: 10px;
    right: 10px;
    background: #667eea;
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.bank-account {
    background: #f8f9fa;
    border-left: 4px solid #667eea;
    padding: 15px;
    border-radius: 10px;
    margin: 10px 0;
}

.countdown {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
}
</style>

<div class="payment-header fade-in">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-white">
                <li class="breadcrumb-item"><a href="index.php" class="text-white">Beranda</a></li>
                <li class="breadcrumb-item"><a href="history.php" class="text-white">Riwayat</a></li>
                <li class="breadcrumb-item active">Pembayaran</li>
            </ol>
        </nav>
        <h2><i class="bi bi-credit-card"></i> Pembayaran</h2>
    </div>
</div>

<div class="container mt-5">
    <?php showAlert(); ?>

    <?php if ($booking['payment_status'] == 'success'): ?>
        <!-- Already Paid -->
        <div class="alert alert-success fade-in">
            <h5><i class="bi bi-check-circle"></i> Pembayaran Berhasil!</h5>
            <p class="mb-0">Pembayaran Anda telah dikonfirmasi. Silakan lihat e-ticket Anda.</p>
            <a href="ticket.php?id=<?= $booking_id ?>" class="btn btn-success mt-2">
                <i class="bi bi-ticket-detailed"></i> Lihat E-Ticket
            </a>
        </div>
    <?php elseif ($booking['payment_status'] == 'pending'): ?>
        <!-- Pending Verification -->
        <div class="alert alert-warning fade-in">
            <h5><i class="bi bi-clock"></i> Menunggu Verifikasi</h5>
            <p class="mb-0">Pembayaran Anda sedang diverifikasi oleh admin. Mohon tunggu.</p>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Booking Summary -->
        <div class="col-md-5 mb-4">
            <div class="card border-0 shadow-sm fade-in">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-receipt"></i> Detail Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="countdown fade-in" style="animation-delay: 0.1s;">
                            <i class="bi bi-clock-history"></i>
                            <div class="h4 mt-2 mb-0">Selesaikan dalam 24 jam</div>
                            <small>Booking akan otomatis dibatalkan jika tidak dibayar</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <strong>Kode Booking</strong>
                        <h4 class="text-primary"><?= $booking['booking_code'] ?></h4>
                    </div>

                    <hr>

                    <table class="table table-borderless">
                        <tr>
                            <td><i class="bi bi-geo-alt"></i> Rute</td>
                            <td class="text-end">
                                <strong><?= $booking['origin_city'] ?></strong><br>
                                <small class="text-muted">ke</small><br>
                                <strong><?= $booking['destination_city'] ?></strong>
                            </td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-calendar"></i> Tanggal</td>
                            <td class="text-end"><strong><?= formatTanggal($booking['departure_date']) ?></strong></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-clock"></i> Jam</td>
                            <td class="text-end"><strong><?= formatWaktu($booking['departure_time']) ?></strong></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-bus-front"></i> Bus</td>
                            <td class="text-end"><strong><?= $booking['bus_number'] ?></strong></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-person"></i> Penumpang</td>
                            <td class="text-end"><strong><?= $booking['passenger_name'] ?></strong></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-chair"></i> Kursi</td>
                            <td class="text-end">
                                <span class="badge bg-warning text-dark">No. <?= $booking['seat_number'] ?></span>
                            </td>
                        </tr>
                    </table>

                    <hr>

                    <table class="table table-borderless">
                        <tr>
                            <td>Harga Tiket</td>
                            <td class="text-end"><strong><?= formatRupiah($booking['total_price']) ?></strong></td>
                        </tr>
                        <tr>
                            <td>Biaya Admin</td>
                            <td class="text-end"><strong>Rp 0</strong></td>
                        </tr>
                        <tr class="table-active">
                            <td><h5 class="mb-0">Total Bayar</h5></td>
                            <td class="text-end">
                                <h4 class="text-success mb-0"><?= formatRupiah($booking['total_price']) ?></h4>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="col-md-7 mb-4">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-wallet2"></i> Pilih Metode Pembayaran</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" id="paymentForm">
                        
                        <!-- Transfer Bank -->
                        <div class="payment-method-card mb-3" onclick="selectPaymentMethod('transfer', this)">
                            <div class="row align-items-center">
                                <div class="col-2 text-center">
                                    <i class="bi bi-bank2 text-primary" style="font-size: 2.5rem;"></i>
                                </div>
                                <div class="col-10">
                                    <h5 class="mb-1">Transfer Bank</h5>
                                    <p class="text-muted mb-0">Transfer ke rekening bank kami</p>
                                </div>
                            </div>
                            
                            <div id="transfer-details" style="display: none;" class="mt-3">
                                <div class="bank-account">
                                    <strong>Bank BCA</strong><br>
                                    No. Rek: <strong>1234567890</strong><br>
                                    a/n: <strong>PT Bus Transport</strong>
                                </div>
                                <div class="bank-account">
                                    <strong>Bank Mandiri</strong><br>
                                    No. Rek: <strong>9876543210</strong><br>
                                    a/n: <strong>PT Bus Transport</strong>
                                </div>
                                
                                <div class="mt-3">
                                    <label class="form-label">Upload Bukti Transfer</label>
                                    <input type="file" class="form-control" name="payment_proof" accept="image/*" required>
                                    <small class="text-muted">Format: JPG, PNG (Max 2MB)</small>
                                </div>
                            </div>
                        </div>

                        <!-- E-Wallet -->
                        <div class="payment-method-card mb-3" onclick="selectPaymentMethod('ewallet', this)">
                            <div class="row align-items-center">
                                <div class="col-2 text-center">
                                    <i class="bi bi-phone text-success" style="font-size: 2.5rem;"></i>
                                </div>
                                <div class="col-10">
                                    <h5 class="mb-1">E-Wallet</h5>
                                    <p class="text-muted mb-0">GoPay, OVO, DANA, ShopeePay</p>
                                </div>
                            </div>
                            
                            <div id="ewallet-details" style="display: none;" class="mt-3">
                                <div class="alert alert-info">
                                    <strong>Nomor E-Wallet:</strong><br>
                                    GoPay/OVO/DANA: <strong>081234567890</strong><br>
                                    a/n: <strong>PT Bus Transport</strong>
                                </div>
                                
                                <div class="mt-3">
                                    <label class="form-label">Upload Bukti Pembayaran</label>
                                    <input type="file" class="form-control" name="payment_proof" accept="image/*" required>
                                    <small class="text-muted">Screenshot bukti transfer</small>
                                </div>
                            </div>
                        </div>

                        <!-- Cash -->
                        <div class="payment-method-card mb-3" onclick="selectPaymentMethod('cash', this)">
                            <div class="row align-items-center">
                                <div class="col-2 text-center">
                                    <i class="bi bi-cash-coin text-warning" style="font-size: 2.5rem;"></i>
                                </div>
                                <div class="col-10">
                                    <h5 class="mb-1">Bayar di Loket</h5>
                                    <p class="text-muted mb-0">Bayar langsung di loket terminal</p>
                                </div>
                            </div>
                            
                            <div id="cash-details" style="display: none;" class="mt-3">
                                <div class="alert alert-warning">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Catatan:</strong><br>
                                    - Tunjukkan kode booking di loket<br>
                                    - Bayar maksimal 3 jam sebelum keberangkatan<br>
                                    - Bawa uang pas
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="payment_method" id="selectedPaymentMethod">

                        <button type="submit" name="submit_payment" class="btn btn-success btn-lg w-100 mt-4" 
                                id="payButton" disabled>
                            <i class="bi bi-check-circle"></i> Konfirmasi Pembayaran
                        </button>

                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="bi bi-shield-check"></i> Pembayaran Anda Aman & Terenkripsi
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function selectPaymentMethod(method, element) {
    // Remove all active classes
    document.querySelectorAll('.payment-method-card').forEach(card => {
        card.classList.remove('active');
    });
    
    // Hide all details
    document.querySelectorAll('[id$="-details"]').forEach(detail => {
        detail.style.display = 'none';
    });
    
    // Remove all required from file inputs
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.removeAttribute('required');
    });
    
    // Add active class to selected
    element.classList.add('active');
    
    // Show selected details
    document.getElementById(method + '-details').style.display = 'block';
    
    // Set payment method
    document.getElementById('selectedPaymentMethod').value = method;
    
    // Enable submit button
    document.getElementById('payButton').disabled = false;
    
    // Set required for file input if not cash
    if (method !== 'cash') {
        const fileInput = document.getElementById(method + '-details').querySelector('input[type="file"]');
        if (fileInput) {
            fileInput.setAttribute('required', 'required');
        }
    }
}

// Form validation
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    const method = document.getElementById('selectedPaymentMethod').value;
    if (!method) {
        e.preventDefault();
        alert('Pilih metode pembayaran terlebih dahulu!');
    }
});
</script>

<?php include '../includes/footer.php'; ?>