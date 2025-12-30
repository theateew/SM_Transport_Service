<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['operator']);

// Process Booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_ticket'])) {
    $schedule_id = (int)$_POST['schedule_id'];
    $seat_id = (int)$_POST['seat_id'];
    $passenger_name = escape($_POST['passenger_name']);
    $passenger_phone = escape($_POST['passenger_phone']);
    $passenger_email = escape($_POST['passenger_email']);
    $payment_method = escape($_POST['payment_method']);
    
    // Get schedule info
    $schedule = fetchOne("SELECT * FROM schedules WHERE id = $schedule_id");
    
    if ($schedule) {
        // Check seat availability
        $seat = fetchOne("SELECT * FROM seats WHERE id = $seat_id AND status = 'available'");
        
        if ($seat) {
            // Generate codes
            $booking_code = generateBookingCode();
            $ticket_code = generateTicketCode();
            
            // Create booking
            $sql = "INSERT INTO bookings (booking_code, user_id, schedule_id, seat_id, passenger_name, 
                    passenger_phone, passenger_email, total_price, booking_type, booking_status, booked_by) 
                    VALUES ('$booking_code', " . $_SESSION['user_id'] . ", $schedule_id, $seat_id, 
                    '$passenger_name', '$passenger_phone', '$passenger_email', " . $schedule['price'] . ", 
                    'offline', 'confirmed', " . $_SESSION['user_id'] . ")";
            
            if (query($sql)) {
                $booking_id = mysqli_insert_id($GLOBALS['conn']);
                
                // Update seat status
                query("UPDATE seats SET status = 'sold' WHERE id = $seat_id");
                
                // Update available seats
                query("UPDATE schedules SET available_seats = available_seats - 1 WHERE id = $schedule_id");
                
                // Create payment record
                query("INSERT INTO payments (booking_id, payment_method, payment_amount, payment_status, 
                       payment_date, verified_by, verified_at) 
                       VALUES ($booking_id, '$payment_method', " . $schedule['price'] . ", 'success', 
                       NOW(), " . $_SESSION['user_id'] . ", NOW())");
                
                // Create ticket
                query("INSERT INTO tickets (booking_id, ticket_code, qr_code) 
                       VALUES ($booking_id, '$ticket_code', '$ticket_code')");
                
                setAlert('success', 'Tiket berhasil dipesan! Kode Booking: ' . $booking_code);
                redirect('sell-ticket.php?success=' . $booking_id);
            }
        } else {
            setAlert('danger', 'Kursi tidak tersedia!');
        }
    }
}

// Get search results
$schedules = [];
if (isset($_GET['search'])) {
    $date = escape($_GET['date']);
    $route_id = (int)$_GET['route_id'];
    
    $schedules = fetchAll("
        SELECT s.*, b.bus_number, b.bus_type, b.total_seats, r.origin_city, r.destination_city
        FROM schedules s
        JOIN buses b ON s.bus_id = b.id
        JOIN routes r ON s.route_id = r.id
        WHERE s.departure_date = '$date'
        AND s.route_id = $route_id
        AND s.status = 'available'
        AND s.available_seats > 0
        ORDER BY s.departure_time ASC
    ");
}

// Get selected schedule details
$selectedSchedule = null;
$seats = [];
if (isset($_GET['schedule_id'])) {
    $schedule_id = (int)$_GET['schedule_id'];
    $selectedSchedule = fetchOne("
        SELECT s.*, b.bus_number, b.bus_type, b.total_seats, r.origin_city, r.destination_city
        FROM schedules s
        JOIN buses b ON s.bus_id = b.id
        JOIN routes r ON s.route_id = r.id
        WHERE s.id = $schedule_id
    ");
    
    if ($selectedSchedule) {
        $seats = fetchAll("SELECT * FROM seats WHERE schedule_id = $schedule_id ORDER BY seat_number ASC");
    }
}

// Get all routes
$routes = fetchAll("SELECT * FROM routes WHERE status = 'active' ORDER BY origin_city ASC");

$pageTitle = 'Penjualan Tiket';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-cart-plus"></i> Penjualan Tiket Loket
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Penjualan Tiket</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php showAlert(); ?>

    <!-- Search Form -->
    <div class="card mb-4 fade-in">
        <div class="card-body search-card">
            <h5 class="card-title mb-4">
                <i class="bi bi-search"></i> Cari Jadwal Bus
            </h5>
            <form method="GET">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Rute Perjalanan</label>
                        <select name="route_id" class="form-select" required>
                            <option value="">Pilih Rute</option>
                            <?php foreach ($routes as $route): ?>
                                <option value="<?= $route['id'] ?>" 
                                        <?= (isset($_GET['route_id']) && $_GET['route_id'] == $route['id']) ? 'selected' : '' ?>>
                                    <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Keberangkatan</label>
                        <input type="date" name="date" class="form-control" 
                               value="<?= $_GET['date'] ?? date('Y-m-d') ?>" 
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-block">&nbsp;</label>
                        <button type="submit" name="search" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Cari Jadwal
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Search Results -->
    <?php if (!empty($schedules)): ?>
        <div class="card mb-4 fade-in">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul"></i> Jadwal Tersedia (<?= count($schedules) ?> hasil)
                </h5>
            </div>
            <div class="card-body">
                <?php foreach ($schedules as $schedule): ?>
                    <div class="route-card">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <h3 class="text-primary mb-0"><?= formatWaktu($schedule['departure_time']) ?></h3>
                                <small class="text-muted"><?= formatTanggal($schedule['departure_date']) ?></small>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center justify-content-center">
                                    <div class="text-center">
                                        <h5 class="mb-0"><?= $schedule['origin_city'] ?></h5>
                                    </div>
                                    <div class="mx-3">
                                        <i class="bi bi-arrow-right-circle-fill text-primary" style="font-size: 2rem;"></i>
                                    </div>
                                    <div class="text-center">
                                        <h5 class="mb-0"><?= $schedule['destination_city'] ?></h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <p class="mb-1">
                                    <i class="bi bi-bus-front"></i> <strong><?= $schedule['bus_number'] ?></strong>
                                </p>
                                <p class="mb-1">
                                    <span class="badge bg-secondary"><?= $schedule['bus_type'] ?></span>
                                    <span class="badge bg-info"><?= $schedule['total_seats'] ?> Kursi</span>
                                </p>
                                <p class="mb-0 text-success">
                                    <i class="bi bi-check-circle"></i> <?= $schedule['available_seats'] ?> kursi tersisa
                                </p>
                            </div>
                            <div class="col-md-3 text-end">
                                <h3 class="text-success mb-2"><?= formatRupiah($schedule['price']) ?></h3>
                                <a href="?schedule_id=<?= $schedule['id'] ?>" class="btn btn-primary">
                                    <i class="bi bi-ticket-detailed"></i> Pilih Kursi
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php elseif (isset($_GET['search'])): ?>
        <div class="alert alert-info fade-in">
            <i class="bi bi-info-circle"></i> Tidak ada jadwal tersedia untuk pencarian Anda.
        </div>
    <?php endif; ?>

    <!-- Seat Selection -->
    <?php if ($selectedSchedule): ?>
        <div class="card fade-in">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="bi bi-grid-3x3-gap"></i> Pilih Kursi - <?= $selectedSchedule['origin_city'] ?> → <?= $selectedSchedule['destination_city'] ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-4">
                            <h6>Denah Kursi <?= $selectedSchedule['bus_number'] ?></h6>
                            <div class="d-flex gap-3 mb-3">
                                <span><span class="seat available" style="display: inline-block;"></span> Tersedia</span>
                                <span><span class="seat selected" style="display: inline-block;"></span> Dipilih</span>
                                <span><span class="seat sold" style="display: inline-block;"></span> Terjual</span>
                            </div>
                        </div>
                        
                        <div class="seat-layout">
                            <div class="text-center mb-3">
                                <div class="p-3" style="background: #f8f9fa; border-radius: 10px; display: inline-block;">
                                    <i class="bi bi-person-circle"></i> <strong>Supir</strong>
                                </div>
                            </div>
                            
                            <div class="row justify-content-center">
                                <?php 
                                $seatsPerRow = 4;
                                $seatCount = 0;
                                foreach ($seats as $seat): 
                                    if ($seatCount % $seatsPerRow == 0 && $seatCount > 0) {
                                        echo '</div><div class="row justify-content-center mt-2">';
                                    }
                                    if ($seatCount == 0) {
                                        echo '<div class="row justify-content-center">';
                                    }
                                ?>
                                    <div class="col-auto">
                                        <div class="seat <?= $seat['status'] ?>" 
                                             data-seat-id="<?= $seat['id'] ?>"
                                             data-seat-number="<?= $seat['seat_number'] ?>"
                                             onclick="selectSeat(this, <?= $seat['status'] == 'available' ? 'true' : 'false' ?>)">
                                            <?= $seat['seat_number'] ?>
                                        </div>
                                    </div>
                                <?php 
                                    $seatCount++;
                                    if ($seatCount == count($seats)) echo '</div>';
                                endforeach; 
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card border-primary">
                            <div class="card-body">
                                <h6 class="card-title">Detail Pemesanan</h6>
                                
                                <form method="POST" id="bookingForm">
                                    <input type="hidden" name="schedule_id" value="<?= $selectedSchedule['id'] ?>">
                                    <input type="hidden" name="seat_id" id="selectedSeatId">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Kursi Dipilih</label>
                                        <input type="text" class="form-control" id="selectedSeatNumber" readonly 
                                               placeholder="Pilih kursi">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nama Penumpang</label>
                                        <input type="text" class="form-control" name="passenger_name" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">No. HP</label>
                                        <input type="tel" class="form-control" name="passenger_phone" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email (Opsional)</label>
                                        <input type="email" class="form-control" name="passenger_email">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Metode Pembayaran</label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="cash">Tunai</option>
                                            <option value="transfer">Transfer</option>
                                            <option value="ewallet">E-Wallet</option>
                                        </select>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Harga Tiket:</span>
                                            <strong class="text-success"><?= formatRupiah($selectedSchedule['price']) ?></strong>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="book_ticket" class="btn btn-success w-100" id="bookButton" disabled>
                                        <i class="bi bi-check-circle"></i> Konfirmasi Pemesanan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
let selectedSeat = null;

function selectSeat(element, isAvailable) {
    if (!isAvailable) return;
    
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
    document.getElementById('selectedSeatId').value = element.dataset.seatId;
    document.getElementById('selectedSeatNumber').value = 'Kursi ' + element.dataset.seatNumber;
    document.getElementById('bookButton').disabled = false;
}
</script>

<?php include '../includes/footer.php'; ?>