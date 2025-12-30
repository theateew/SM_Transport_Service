<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['passenger']);

// Get all routes for search form
$routes = fetchAll("SELECT * FROM routes WHERE status = 'active' ORDER BY origin_city ASC");

// Get search results
$schedules = [];
$searchPerformed = false;

if (isset($_GET['route_id']) && isset($_GET['date'])) {
    $searchPerformed = true;
    $route_id = (int)$_GET['route_id'];
    $date = escape($_GET['date']);
    
    $schedules = fetchAll("
        SELECT s.*, b.bus_number, b.bus_type, b.total_seats, b.facilities,
               r.origin_city, r.destination_city, r.distance_km, r.estimated_duration
        FROM schedules s
        JOIN buses b ON s.bus_id = b.id
        JOIN routes r ON s.route_id = r.id
        WHERE s.departure_date = '$date'
        AND s.route_id = $route_id
        AND s.status = 'available'
        AND s.available_seats > 0
        ORDER BY s.departure_time ASC
    ");
    
    // Get route info
    $routeInfo = fetchOne("SELECT * FROM routes WHERE id = $route_id");
}

$pageTitle = 'Cari Tiket';
include '../includes/header.php';
?>

<style>
.search-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    color: white;
    margin-top: -20px;
    border-radius: 0 0 30px 30px;
}

.schedule-item {
    transition: all 0.3s ease;
    border-left: 5px solid transparent;
}

.schedule-item:hover {
    border-left-color: #667eea;
    transform: translateX(5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.facility-badge {
    background: #f0f0f0;
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 0.85rem;
    margin: 3px;
    display: inline-block;
}

.price-highlight {
    font-size: 2rem;
    font-weight: 700;
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
</style>

<div class="search-header fade-in">
    <div class="container">
        <h2 class="mb-4">
            <i class="bi bi-search"></i> Cari Tiket Bus
        </h2>
        
        <!-- Search Form -->
        <div class="search-card">
            <form method="GET">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">
                            <i class="bi bi-geo-alt"></i> Rute Perjalanan
                        </label>
                        <select name="route_id" class="form-select form-select-lg" required>
                            <option value="">Pilih Rute</option>
                            <?php foreach ($routes as $route): ?>
                                <option value="<?= $route['id'] ?>" 
                                        <?= (isset($_GET['route_id']) && $_GET['route_id'] == $route['id']) ? 'selected' : '' ?>>
                                    <?= $route['origin_city'] ?> → <?= $route['destination_city'] ?>
                                    (<?= $route['distance_km'] ?> km)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="bi bi-calendar"></i> Tanggal Keberangkatan
                        </label>
                        <input type="date" name="date" class="form-control form-control-lg" 
                               value="<?= $_GET['date'] ?? date('Y-m-d') ?>" 
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-block">&nbsp;</label>
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-search"></i> Cari Jadwal
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="container mt-5">
    <?php if ($searchPerformed): ?>
        <?php if (!empty($schedules)): ?>
            <!-- Route Info Banner -->
            <div class="alert alert-info fade-in">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-2">
                            <i class="bi bi-info-circle"></i> 
                            <?= $routeInfo['origin_city'] ?> → <?= $routeInfo['destination_city'] ?>
                        </h5>
                        <p class="mb-0">
                            <i class="bi bi-rulers"></i> Jarak: <?= $routeInfo['distance_km'] ?> km | 
                            <i class="bi bi-clock"></i> Estimasi: <?= $routeInfo['estimated_duration'] ?> | 
                            <i class="bi bi-bus-front"></i> <?= count($schedules) ?> bus tersedia
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <strong class="text-primary">
                            <i class="bi bi-calendar-event"></i> 
                            <?= formatTanggal($_GET['date']) ?>
                        </strong>
                    </div>
                </div>
            </div>

            <!-- Schedule List -->
            <div class="row">
                <?php foreach ($schedules as $schedule): ?>
                    <div class="col-12 mb-4 fade-in" style="animation-delay: <?= 0.1 * ($loop ?? 0) ?>s;">
                        <div class="card schedule-item border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="row align-items-center">
                                    <!-- Time & Bus Info -->
                                    <div class="col-md-2 text-center border-end">
                                        <h2 class="text-primary mb-2">
                                            <?= formatWaktu($schedule['departure_time']) ?>
                                        </h2>
                                        <p class="mb-0 text-muted">
                                            <i class="bi bi-bus-front"></i>
                                            <strong><?= $schedule['bus_number'] ?></strong>
                                        </p>
                                        <span class="badge bg-secondary mt-2">
                                            <?= $schedule['bus_type'] ?>
                                        </span>
                                    </div>

                                    <!-- Route Details -->
                                    <div class="col-md-4 border-end">
                                        <div class="timeline">
                                            <div class="timeline-item">
                                                <h5 class="mb-1"><?= $schedule['origin_city'] ?></h5>
                                                <small class="text-muted">Keberangkatan</small>
                                            </div>
                                            <div class="my-3 text-center">
                                                <i class="bi bi-arrow-down-circle text-primary"></i>
                                                <small class="d-block text-muted">
                                                    <?= $schedule['estimated_duration'] ?>
                                                </small>
                                            </div>
                                            <div class="timeline-item">
                                                <h5 class="mb-1"><?= $schedule['destination_city'] ?></h5>
                                                <small class="text-muted">Tujuan</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Facilities & Seats -->
                                    <div class="col-md-3 border-end">
                                        <h6 class="mb-2">
                                            <i class="bi bi-star-fill text-warning"></i> Fasilitas
                                        </h6>
                                        <div class="mb-3">
                                            <?php 
                                            $facilities = explode(',', $schedule['facilities']);
                                            foreach ($facilities as $facility): 
                                                if (trim($facility)):
                                            ?>
                                                <span class="facility-badge">
                                                    <i class="bi bi-check-circle text-success"></i> 
                                                    <?= trim($facility) ?>
                                                </span>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            ?>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <?php if ($schedule['available_seats'] <= 5): ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-exclamation-triangle"></i> 
                                                    Hanya <?= $schedule['available_seats'] ?> kursi tersisa!
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> 
                                                    <?= $schedule['available_seats'] ?> kursi tersedia
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Price & Action -->
                                    <div class="col-md-3 text-center">
                                        <p class="text-muted mb-1">Harga per orang</p>
                                        <div class="price-highlight mb-3">
                                            <?= formatRupiah($schedule['price']) ?>
                                        </div>
                                        <a href="booking.php?schedule_id=<?= $schedule['id'] ?>" 
                                           class="btn btn-primary btn-lg w-100">
                                            <i class="bi bi-ticket-detailed"></i> Pilih Jadwal
                                        </a>
                                        <small class="text-muted d-block mt-2">
                                            <i class="bi bi-shield-check"></i> Pembayaran Aman
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php $loop = ($loop ?? 0) + 1; ?>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <!-- No Results -->
            <div class="text-center py-5 fade-in">
                <i class="bi bi-calendar-x" style="font-size: 5rem; color: #ddd;"></i>
                <h3 class="mt-4 text-muted">Tidak Ada Jadwal Tersedia</h3>
                <p class="text-muted">
                    Maaf, tidak ada jadwal bus yang tersedia untuk rute dan tanggal yang Anda pilih.
                </p>
                <div class="mt-4">
                    <a href="search.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left"></i> Cari Lagi
                    </a>
                    <a href="index.php" class="btn btn-outline-primary">
                        <i class="bi bi-house"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- Initial State -->
        <div class="text-center py-5 fade-in">
            <i class="bi bi-search" style="font-size: 5rem; color: #667eea;"></i>
            <h3 class="mt-4">Cari Tiket Bus Anda</h3>
            <p class="text-muted">
                Pilih rute dan tanggal keberangkatan untuk melihat jadwal tersedia
            </p>
        </div>

        <!-- Popular Routes Suggestion -->
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="mb-4 text-center">
                    <i class="bi bi-star-fill text-warning"></i> Rute Populer
                </h4>
                <div class="row">
                    <?php 
                    $popularRoutes = array_slice($routes, 0, 6);
                    foreach ($popularRoutes as $route): 
                    ?>
                        <div class="col-md-4 mb-3">
                            <a href="?route_id=<?= $route['id'] ?>&date=<?= date('Y-m-d') ?>" 
                               class="text-decoration-none">
                                <div class="card border-0 shadow-sm feature-card">
                                    <div class="card-body text-center">
                                        <i class="bi bi-geo-alt-fill text-primary" style="font-size: 2rem;"></i>
                                        <h5 class="mt-3 mb-2"><?= $route['origin_city'] ?></h5>
                                        <i class="bi bi-arrow-down text-primary"></i>
                                        <h5 class="mt-2"><?= $route['destination_city'] ?></h5>
                                        <p class="text-muted mb-0">
                                            <small><?= $route['distance_km'] ?> km | <?= $route['estimated_duration'] ?></small>
                                        </p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>