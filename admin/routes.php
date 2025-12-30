<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if (query("DELETE FROM routes WHERE id = $id")) {
        setAlert('success', 'Rute berhasil dihapus');
        redirect('routes.php');
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $origin_city = escape($_POST['origin_city']);
    $destination_city = escape($_POST['destination_city']);
    $distance_km = (float)$_POST['distance_km'];
    $estimated_duration = escape($_POST['estimated_duration']);
    $status = escape($_POST['status']);
    
    if (isset($_POST['id']) && $_POST['id']) {
        // Update
        $id = (int)$_POST['id'];
        $sql = "UPDATE routes SET 
                origin_city = '$origin_city',
                destination_city = '$destination_city',
                distance_km = $distance_km,
                estimated_duration = '$estimated_duration',
                status = '$status'
                WHERE id = $id";
        
        if (query($sql)) {
            setAlert('success', 'Rute berhasil diupdate');
            redirect('routes.php');
        }
    } else {
        // Insert
        $sql = "INSERT INTO routes (origin_city, destination_city, distance_km, estimated_duration, status) 
                VALUES ('$origin_city', '$destination_city', $distance_km, '$estimated_duration', '$status')";
        
        if (query($sql)) {
            setAlert('success', 'Rute berhasil ditambahkan');
            redirect('routes.php');
        }
    }
}

// Get all routes
$routes = fetchAll("
    SELECT r.*, 
           COUNT(DISTINCT s.id) as total_schedules,
           COUNT(DISTINCT b.id) as total_bookings
    FROM routes r
    LEFT JOIN schedules s ON r.id = s.route_id
    LEFT JOIN bookings b ON s.id = b.schedule_id
    GROUP BY r.id
    ORDER BY r.created_at DESC
");

// Get route for edit
$editRoute = null;
if (isset($_GET['edit'])) {
    $editRoute = fetchOne("SELECT * FROM routes WHERE id = " . (int)$_GET['edit']);
}

$pageTitle = 'Manajemen Rute';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="fade-in">
                <i class="bi bi-signpost-2"></i> Manajemen Rute Perjalanan
            </h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#routeModal">
                <i class="bi bi-plus-circle"></i> Tambah Rute
            </button>
        </div>
    </div>

    <?php showAlert(); ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Rute</h6>
                            <h3 class="mb-0"><?= count($routes) ?></h3>
                        </div>
                        <i class="bi bi-signpost-2-fill text-primary" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Rute Aktif</h6>
                            <h3 class="mb-0">
                                <?= countRows("SELECT * FROM routes WHERE status = 'active'") ?>
                            </h3>
                        </div>
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Jadwal</h6>
                            <h3 class="mb-0">
                                <?= countRows("SELECT * FROM schedules") ?>
                            </h3>
                        </div>
                        <i class="bi bi-calendar-check-fill text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.3s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Pemesanan</h6>
                            <h3 class="mb-0">
                                <?= countRows("SELECT * FROM bookings") ?>
                            </h3>
                        </div>
                        <i class="bi bi-ticket-perforated-fill text-info" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Routes Table -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.4s;">
        <div class="card-header bg-white">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0"><i class="bi bi-list-ul"></i> Daftar Rute</h5>
                </div>
                <div class="col-md-6">
                    <input type="text" class="form-control" id="searchInput" 
                           placeholder="🔍 Cari rute...">
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="routesTable">
                    <thead class="table-dark">
                        <tr>
                            <th width="5%">No</th>
                            <th width="20%">Kota Asal</th>
                            <th width="20%">Kota Tujuan</th>
                            <th width="12%">Jarak</th>
                            <th width="13%">Estimasi Waktu</th>
                            <th width="10%">Jadwal</th>
                            <th width="10%">Status</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($routes)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p class="mt-3">Belum ada data rute</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($routes as $route): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= $route['origin_city'] ?></strong>
                                    </td>
                                    <td>
                                        <strong><?= $route['destination_city'] ?></strong>
                                    </td>
                                    <td>
                                        <i class="bi bi-rulers"></i> <?= $route['distance_km'] ?> km
                                    </td>
                                    <td>
                                        <i class="bi bi-clock"></i> <?= $route['estimated_duration'] ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?= $route['total_schedules'] ?> jadwal</span>
                                    </td>
                                    <td>
                                        <?php if ($route['status'] == 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="?edit=<?= $route['id'] ?>" 
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?delete=<?= $route['id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Yakin ingin menghapus rute ini?\n\nPeringatan: Semua jadwal terkait akan ikut terhapus!')"
                                               title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add/Edit Route -->
<div class="modal fade" id="routeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-signpost-2"></i>
                        <?= $editRoute ? 'Edit Rute' : 'Tambah Rute' ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($editRoute): ?>
                        <input type="hidden" name="id" value="<?= $editRoute['id'] ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-geo-alt"></i> Kota Asal
                            </label>
                            <input type="text" class="form-control" name="origin_city" 
                                   value="<?= $editRoute['origin_city'] ?? '' ?>" 
                                   placeholder="Contoh: Jakarta" required>
                            <small class="text-muted">Kota keberangkatan</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-geo-alt-fill"></i> Kota Tujuan
                            </label>
                            <input type="text" class="form-control" name="destination_city" 
                                   value="<?= $editRoute['destination_city'] ?? '' ?>" 
                                   placeholder="Contoh: Bandung" required>
                            <small class="text-muted">Kota tujuan</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-rulers"></i> Jarak (km)
                            </label>
                            <input type="number" step="0.01" class="form-control" name="distance_km" 
                                   value="<?= $editRoute['distance_km'] ?? '' ?>" 
                                   placeholder="Contoh: 150" required>
                            <small class="text-muted">Jarak dalam kilometer</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-clock"></i> Estimasi Waktu
                            </label>
                            <input type="text" class="form-control" name="estimated_duration" 
                                   value="<?= $editRoute['estimated_duration'] ?? '' ?>" 
                                   placeholder="Contoh: 3 jam" required>
                            <small class="text-muted">Contoh: 3 jam, 4.5 jam</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="bi bi-toggle-on"></i> Status
                        </label>
                        <select name="status" class="form-select" required>
                            <option value="active" <?= ($editRoute['status'] ?? '') == 'active' ? 'selected' : '' ?>>
                                Aktif
                            </option>
                            <option value="inactive" <?= ($editRoute['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>
                                Tidak Aktif
                            </option>
                        </select>
                        <small class="text-muted">Hanya rute aktif yang bisa dijadwalkan</small>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Tips:</strong> Pastikan nama kota konsisten untuk memudahkan pencarian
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

<?php if ($editRoute): ?>
<script>
    window.onload = function() {
        var modal = new bootstrap.Modal(document.getElementById('routeModal'));
        modal.show();
    }
</script>
<?php endif; ?>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchValue = this.value.toLowerCase();
    const table = document.getElementById('routesTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let row of rows) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchValue) ? '' : 'none';
    }
});
</script>

<?php include '../includes/footer.php'; ?>