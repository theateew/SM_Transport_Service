<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Delete related seats first
    query("DELETE FROM seats WHERE schedule_id = $id");
    
    if (query("DELETE FROM schedules WHERE id = $id")) {
        setAlert('success', 'Jadwal berhasil dihapus');
        redirect('schedules.php');
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bus_id = (int)$_POST['bus_id'];
    $route_id = (int)$_POST['route_id'];
    $departure_date = escape($_POST['departure_date']);
    $departure_time = escape($_POST['departure_time']);
    $arrival_time = escape($_POST['arrival_time']);
    $price = (float)$_POST['price'];
    $status = escape($_POST['status']);
    
    // Get bus total seats
    $bus = fetchOne("SELECT total_seats FROM buses WHERE id = $bus_id");
    $available_seats = $bus['total_seats'];
    
    if (isset($_POST['id']) && $_POST['id']) {
        // Update
        $id = (int)$_POST['id'];
        $sql = "UPDATE schedules SET 
                bus_id = $bus_id,
                route_id = $route_id,
                departure_date = '$departure_date',
                departure_time = '$departure_time',
                arrival_time = '$arrival_time',
                price = $price,
                status = '$status'
                WHERE id = $id";
        
        if (query($sql)) {
            setAlert('success', 'Jadwal berhasil diupdate');
            redirect('schedules.php');
        }
    } else {
        // Insert
        $sql = "INSERT INTO schedules (bus_id, route_id, departure_date, departure_time, 
                arrival_time, price, available_seats, status) 
                VALUES ($bus_id, $route_id, '$departure_date', '$departure_time', 
                '$arrival_time', $price, $available_seats, '$status')";
        
        if (query($sql)) {
            $schedule_id = mysqli_insert_id($GLOBALS['conn']);
            
            // Create seats for this schedule
            createSeatsForSchedule($schedule_id, $available_seats);
            
            setAlert('success', 'Jadwal berhasil ditambahkan dan kursi telah dibuat');
            redirect('schedules.php');
        }
    }
}

// Get filter
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterRoute = $_GET['route'] ?? '';

// Build query
$whereClause = "s.departure_date >= '$filterDate'";
if ($filterRoute) {
    $whereClause .= " AND s.route_id = " . (int)$filterRoute;
}

// Get schedules
$schedules = fetchAll("
    SELECT s.*, 
           b.bus_number, b.bus_type, b.total_seats,
           r.origin_city, r.destination_city,
           COUNT(DISTINCT bk.id) as total_bookings
    FROM schedules s
    JOIN buses b ON s.bus_id = b.id
    JOIN routes r ON s.route_id = r.id
    LEFT JOIN bookings bk ON s.id = bk.schedule_id
    WHERE $whereClause
    GROUP BY s.id
    ORDER BY s.departure_date ASC, s.departure_time ASC
");

// Get data for form
$buses = fetchAll("SELECT * FROM buses WHERE status = 'active' ORDER BY bus_number ASC");
$routes = fetchAll("SELECT * FROM routes WHERE status = 'active' ORDER BY origin_city ASC");

// Get schedule for edit
$editSchedule = null;
if (isset($_GET['edit'])) {
    $editSchedule = fetchOne("SELECT * FROM schedules WHERE id = " . (int)$_GET['edit']);
}

$pageTitle = 'Manajemen Jadwal';
include '../includes/header.php';
?>

<style>
.schedule-card {
    border-left: 5px solid #667eea;
    transition: all 0.3s ease;
}
.schedule-card:hover {
    transform: translateX(10px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.schedule-card.full {
    border-left-color: #dc3545;
}
.schedule-card.available {
    border-left-color: #28a745;
}
</style>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="fade-in">
                <i class="bi bi-calendar-check"></i> Manajemen Jadwal Keberangkatan
            </h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                <i class="bi bi-plus-circle"></i> Tambah Jadwal
            </button>
        </div>
    </div>

    <?php showAlert(); ?>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4 fade-in">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">
                        <i class="bi bi-calendar"></i> Tanggal
                    </label>
                    <input type="date" name="date" class="form-control" 
                           value="<?= $filterDate ?>" min="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">
                        <i class="bi bi-signpost-2"></i> Rute
                    </label>
                    <select name="route" class="form-select">
                        <option value="">Semua Rute</option>
                        <?php foreach ($routes as $route): ?>
                            <option value="<?= $route['id'] ?>" <?= $filterRoute == $route['id'] ? 'selected' : '' ?>>
                                <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label d-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Filter
                    </button>
                    <a href="schedules.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Schedules List -->
    <?php if (empty($schedules)): ?>
        <div class="text-center py-5">
            <i class="bi bi-calendar-x" style="font-size: 5rem; color: #ddd;"></i>
            <h3 class="mt-4 text-muted">Tidak Ada Jadwal</h3>
            <p class="text-muted">Belum ada jadwal untuk tanggal dan rute yang dipilih</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                <i class="bi bi-plus-circle"></i> Buat Jadwal Baru
            </button>
        </div>
    <?php else: ?>
        <div class="row">
            <?php 
            $currentDate = '';
            foreach ($schedules as $schedule): 
                $scheduleDate = date('Y-m-d', strtotime($schedule['departure_date']));
                
                // Show date header if changed
                if ($currentDate != $scheduleDate):
                    if ($currentDate != '') echo '</div>'; // Close previous row
                    $currentDate = $scheduleDate;
            ?>
                <div class="col-12 mt-4 mb-3">
                    <h4 class="fade-in">
                        <i class="bi bi-calendar-event"></i> 
                        <?= formatTanggal($schedule['departure_date']) ?>
                    </h4>
                    <hr>
                </div>
            <?php endif; ?>

            <div class="col-md-6 mb-3">
                <div class="card schedule-card <?= $schedule['available_seats'] == 0 ? 'full' : 'available' ?> border-0 shadow-sm fade-in">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <!-- Time -->
                            <div class="col-md-2 text-center border-end">
                                <h3 class="text-primary mb-0">
                                    <?= formatWaktu($schedule['departure_time']) ?>
                                </h3>
                                <small class="text-muted">Berangkat</small>
                            </div>

                            <!-- Route Info -->
                            <div class="col-md-5 border-end">
                                <div class="mb-2">
                                    <strong><?= $schedule['origin_city'] ?></strong>
                                    <i class="bi bi-arrow-right mx-2 text-primary"></i>
                                    <strong><?= $schedule['destination_city'] ?></strong>
                                </div>
                                <p class="mb-1 text-muted">
                                    <i class="bi bi-bus-front"></i> <?= $schedule['bus_number'] ?>
                                    <span class="badge bg-secondary"><?= $schedule['bus_type'] ?></span>
                                </p>
                                <p class="mb-0">
                                    <strong class="text-success"><?= formatRupiah($schedule['price']) ?></strong>
                                </p>
                            </div>

                            <!-- Stats -->
                            <div class="col-md-3 text-center border-end">
                                <div class="mb-2">
                                    <?php if ($schedule['available_seats'] == 0): ?>
                                        <span class="badge bg-danger">PENUH</span>
                                    <?php elseif ($schedule['available_seats'] <= 5): ?>
                                        <span class="badge bg-warning text-dark">
                                            <?= $schedule['available_seats'] ?> kursi tersisa
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            <?= $schedule['available_seats'] ?> kursi tersedia
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?= $schedule['total_bookings'] ?> pemesanan
                                </small>
                            </div>

                            <!-- Actions -->
                            <div class="col-md-2 text-center">
                                <a href="?edit=<?= $schedule['id'] ?>" 
                                   class="btn btn-sm btn-warning mb-2 w-100">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="?delete=<?= $schedule['id'] ?>" 
                                   class="btn btn-sm btn-danger w-100"
                                   onclick="return confirm('Yakin ingin menghapus jadwal ini?')">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Add/Edit Schedule -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-calendar-plus"></i>
                        <?= $editSchedule ? 'Edit Jadwal' : 'Tambah Jadwal' ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($editSchedule): ?>
                        <input type="hidden" name="id" value="<?= $editSchedule['id'] ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-bus-front"></i> Bus
                            </label>
                            <select name="bus_id" class="form-select" required>
                                <option value="">Pilih Bus</option>
                                <?php foreach ($buses as $bus): ?>
                                    <option value="<?= $bus['id'] ?>" 
                                            <?= ($editSchedule['bus_id'] ?? '') == $bus['id'] ? 'selected' : '' ?>>
                                        <?= $bus['bus_number'] ?> - <?= $bus['bus_type'] ?> 
                                        (<?= $bus['total_seats'] ?> kursi)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-signpost-2"></i> Rute
                            </label>
                            <select name="route_id" class="form-select" required>
                                <option value="">Pilih Rute</option>
                                <?php foreach ($routes as $route): ?>
                                    <option value="<?= $route['id'] ?>"
                                            <?= ($editSchedule['route_id'] ?? '') == $route['id'] ? 'selected' : '' ?>>
                                        <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                <i class="bi bi-calendar"></i> Tanggal Berangkat
                            </label>
                            <input type="date" class="form-control" name="departure_date" 
                                   value="<?= $editSchedule['departure_date'] ?? '' ?>" 
                                   min="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                <i class="bi bi-clock"></i> Jam Berangkat
                            </label>
                            <input type="time" class="form-control" name="departure_time" 
                                   value="<?= $editSchedule['departure_time'] ?? '' ?>" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">
                                <i class="bi bi-clock-history"></i> Jam Tiba (Estimasi)
                            </label>
                            <input type="time" class="form-control" name="arrival_time" 
                                   value="<?= $editSchedule['arrival_time'] ?? '' ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-cash"></i> Harga Tiket (Rp)
                            </label>
                            <input type="number" class="form-control" name="price" 
                                   value="<?= $editSchedule['price'] ?? '' ?>" 
                                   placeholder="75000" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-toggle-on"></i> Status
                            </label>
                            <select name="status" class="form-select" required>
                                <option value="available" 
                                        <?= ($editSchedule['status'] ?? '') == 'available' ? 'selected' : '' ?>>
                                    Tersedia
                                </option>
                                <option value="full" 
                                        <?= ($editSchedule['status'] ?? '') == 'full' ? 'selected' : '' ?>>
                                    Penuh
                                </option>
                                <option value="cancelled" 
                                        <?= ($editSchedule['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>
                                    Dibatalkan
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Info:</strong> Kursi akan dibuat otomatis sesuai kapasitas bus
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($editSchedule): ?>
<script>
    window.onload = function() {
        var modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
        modal.show();
    }
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>