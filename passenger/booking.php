<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get schedule details
if (!isset($_GET['schedule_id'])) {
    redirect('search.php');
}

$schedule_id = (int)$_GET['schedule_id'];

$schedule = fetchOne("
    SELECT s.*, b.bus_number, b.bus_type, b.total_seats, b.facilities,
           r.origin_city, r.destination_city, r.distance_km, r.estimated_duration
    FROM schedules s
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    WHERE s.id = $schedule_id
");

if (!$schedule) {
    setAlert('danger', 'Jadwal tidak ditemukan!');
    redirect('search.php');
}

// Get seats
$seats = fetchAll("SELECT * FROM seats WHERE schedule_id = $schedule_id ORDER BY seat_number ASC");

// Process booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_ticket'])) {
    $seat_id = (int)$_POST['seat_id'];
    $passenger_name = escape($_POST['passenger_name']);
    $passenger_phone = escape($_POST['passenger_phone']);
    $passenger_email = escape($_POST['passenger_email']);
    
    // Verify seat availability
    $seat = fetchOne("SELECT * FROM seats WHERE id = $seat_id AND status = 'available'");
    
    if ($seat) {
        $booking_code = generateBookingCode();
        
        // Create booking
        $sql = "INSERT INTO bookings (booking_code, user_id, schedule_id, seat_id, 
                passenger_name, passenger_phone, passenger_email, total_price, 
                booking_type, booking_status) 
                VALUES ('$booking_code', " . $_SESSION['user_id'] . ", $schedule_id, $seat_id, 
                '$passenger_name', '$passenger_phone', '$passenger_email', " . $schedule['price'] . ", 
                'online', 'pending')";
        
        if (query($sql)) {
            $booking_id = mysqli_insert_id($GLOBALS['conn']);
            
            // Update seat status
            query("UPDATE seats SET status = 'booked' WHERE id = $seat_id");
            
            // Update available seats
            query("UPDATE schedules SET available_seats = available_seats - 1 WHERE id = $schedule_id");
            
            setAlert('success', 'Booking berhasil! Silakan lanjutkan pembayaran.');
            redirect('payment.php?id=' . $booking_id);
        }
    } else {
        setAlert('danger', 'Kursi sudah tidak tersedia!');
        redirect('booking.php?schedule_id=' . $schedule_id);
    }
}

// Get user info for autofill
$user = getUserInfo($_SESSION['user_id']);

$pageTitle = 'Booking Tiket';
include '../includes/header.php';
?>

<style>
.booking-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px 0;
    color: white;
    margin-top: -20px;
    border-radius: 0 0 20px 20px;
}

.bus-layout {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.driver-seat {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 30px;
    border-radius: 10px;
    display: inline-block;
    margin-bottom: 20px;
}

.seat-row {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-bottom: 15px;
}

.seat-gap {
    width: 50px;
}

.legend-item {
    display: inline-flex;
    align-items: center;
    margin: 10px 15px;
}

.booking-summary {
    position: sticky;
    top: 100px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.total-price {
    font-size: 2rem;
    font-weight: 700;
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.seat.selected {
    animation: pulse 0.5s ease-in-out;
}
</style>

<div class="booking-header fade-in">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb text-white">
                <li class="breadcrumb-item"><a href="index.php" class="text-white">Beranda</a></li>
                <li class="breadcrumb-item"><a href="search.php" class="text-white">Cari Tiket</a></li>
                <li class="breadcrumb-item active">Booking</li>
            </ol>
        </nav>
        <h2><i class="bi bi-ticket-detailed"></i> Booking Tiket</h2>
    </div>
</div>

<div class="container mt-5">
    <?php showAlert(); ?>
    
    <!-- Schedule Info -->
    <div class="card mb-4 fade-in border-0 shadow-sm">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-3 text-center border-end">
                    <h3 class="text-primary"><?= formatWaktu($schedule['departure_time']) ?></h3>
                    <p class="mb-0 text-muted"><?= formatTanggal($schedule['departure_date']) ?></p>
                </div>
                <div class="col-md-4 text-center border-end">
                    <div class="d-flex align-items-center justify-content-center">
                        <div>
                            <h5 class="mb-0"><?= $schedule['origin_city'] ?></h5>
                        </div>
                        <div class="mx-3">
                            <i class="bi bi-arrow-right-circle-fill text-primary" style="font-size: 2rem;"></i>
                        </div>
                        <div>
                            <h5 class="mb-0"><?= $schedule['destination_city'] ?></h5>
                        </div>
                    </div>
                    <small class="text-muted"><?= $schedule['distance_km'] ?> km | <?= $schedule['estimated_duration'] ?></small>
                </div>
                <div class="col-md-3 text-center border-end">
                    <p class="mb-1"><i class="bi bi-bus-front"></i> <strong><?= $schedule['bus_number'] ?></strong></p>
                    <span class="badge bg-secondary"><?= $schedule['bus_type'] ?></span>
                </div>
                <div class="col-md-2 text-center">
                    <h4 class="text-success mb-0"><?= formatRupiah($schedule['price']) ?></h4>
                    <small class="text-muted">per orang</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Seat Selection -->
        <div class="col-md-7 mb-4">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-grid-3x3-gap"></i> Pilih Kursi Anda</h5>
                </div>
                <div class="card-body bus-layout">
                    <!-- Legend -->
                    <div class="text-center mb-4">
                        <div class="legend-item">
                            <div class="seat available" style="margin: 0 5px;"></div>
                            <span>Tersedia</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat selected" style="margin: 0 5px;"></div>
                            <span>Dipilih</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat sold" style="margin: 0 5px;"></div>
                            <span>Terisi</span>
                        </div>
                    </div>

                    <!-- Driver Seat -->
                    <div class="text-center mb-4">
                        <div class="driver-seat">
                            <i class="bi bi-person-circle"></i> Supir
                        </div>
                    </div>

                    <!-- Seat Layout -->
                    <div id="seatLayout">
                        <?php
                        $seatsPerRow = 4;
                        $rowCount = ceil(count($seats) / $seatsPerRow);
                        $seatIndex = 0;
                        
                        for ($row = 0; $row < $rowCount; $row++):
                        ?>
                            <div class="seat-row">
                                <?php for ($col = 0; $col < $seatsPerRow; $col++): ?>
                                    <?php if ($col == 2): ?>
                                        <div class="seat-gap"></div>
                                    <?php endif; ?>
                                    
                                    <?php if ($seatIndex < count($seats)): ?>
                                        <?php $seat = $seats[$seatIndex]; ?>
                                        <div class="seat <?= $seat['status'] ?>" 
                                             data-seat-id="<?= $seat['id'] ?>"
                                             data-seat-number="<?= $seat['seat_number'] ?>"
                                             data-status="<?= $seat['status'] ?>"
                                             onclick="selectSeat(this)">
                                            <?= $seat['seat_number'] ?>
                                        </div>
                                        <?php $seatIndex++; ?>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Form -->
        <div class="col-md-5 mb-4">
            <div class="booking-summary fade-in" style="animation-delay: 0.2s;">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Detail Pemesanan</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="bookingForm">
                            <input type="hidden" name="seat_id" id="selectedSeatId">
                            
                            <div class="alert alert-info">
                                <strong>Kursi Dipilih:</strong>
                                <h4 id="selectedSeatDisplay" class="mb-0 mt-2 text-primary">
                                    Pilih kursi terlebih dahulu
                                </h4>
                            </div>

                            <h6 class="mb-3"><i class="bi bi-person-fill"></i> Data Penumpang</h6>

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="passenger_name" 
                                       value="<?= $user['full_name'] ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nomor HP</label>
                                <input type="tel" class="form-control" name="passenger_phone" 
                                       value="<?= $user['phone'] ?>" required>
                                <small class="text-muted">Untuk notifikasi & konfirmasi</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="passenger_email" 
                                       value="<?= $user['email'] ?>" required>
                                <small class="text-muted">E-ticket akan dikirim ke email</small>
                            </div>

                            <hr class="my-4">

                            <h6 class="mb-3"><i class="bi bi-receipt"></i> Ringkasan</h6>

                            <div class="summary-item">
                                <span>Harga Tiket:</span>
                                <strong><?= formatRupiah($schedule['price']) ?></strong>
                            </div>

                            <div class="summary-item">
                                <span>Biaya Admin:</span>
                                <strong>Rp 0</strong>
                            </div>

                            <div class="summary-item border-0 pt-3">
                                <span class="h5">Total:</span>
                                <span class="total-price"><?= formatRupiah($schedule['price']) ?></span>
                            </div>

                            <button type="submit" name="book_ticket" class="btn btn-success btn-lg w-100 mt-4" 
                                    id="bookButton" disabled>
                                <i class="bi bi-check-circle"></i> Lanjutkan ke Pembayaran
                            </button>

                            <div class="text-center mt-3">
                                <small class="text-muted">
                                    <i class="bi bi-shield-check"></i> Transaksi Aman & Terenkripsi
                                </small>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Additional Info -->
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body">
                        <h6><i class="bi bi-info-circle text-info"></i> Informasi Penting</h6>
                        <ul class="small text-muted mb-0">
                            <li>Harap datang 30 menit sebelum keberangkatan</li>
                            <li>Tunjukkan e-ticket atau kode booking saat check-in</li>
                            <li>Pembatalan dapat dilakukan maks. 6 jam sebelum keberangkatan</li>
                            <li>Bagasi maksimal 20kg per penumpang</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let selectedSeat = null;

function selectSeat(element) {
    const status = element.getAttribute('data-status');
    
    // Check if seat is available
    if (status !== 'available') {
        alert('Kursi ini tidak tersedia!');
        return;
    }
    
    // Remove previous selection
    if (selectedSeat) {
        selectedSeat.classList.remove('selected');
        selectedSeat.classList.add('available');
    }
    
    // Select new seat
    element.classList.remove('available');
    element.classList.add('selected');
    selectedSeat = element;
    
    // Update form
    const seatId = element.getAttribute('data-seat-id');
    const seatNumber = element.getAttribute('data-seat-number');
    
    document.getElementById('selectedSeatId').value = seatId;
    document.getElementById('selectedSeatDisplay').textContent = 'Kursi No. ' + seatNumber;
    document.getElementById('bookButton').disabled = false;
}

// Form validation
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    if (!selectedSeat) {
        e.preventDefault();
        alert('Silakan pilih kursi terlebih dahulu!');
    }
});
</script>

<?php include '../includes/footer.php'; ?>