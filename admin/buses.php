<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if (query("DELETE FROM buses WHERE id = $id")) {
        setAlert('success', 'Bus berhasil dihapus');
        redirect('buses.php');
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bus_number = escape($_POST['bus_number']);
    $license_plate = escape($_POST['license_plate']);
    $bus_type = escape($_POST['bus_type']);
    $total_seats = (int)$_POST['total_seats'];
    $facilities = escape($_POST['facilities']);
    $status = escape($_POST['status']);
    
    if (isset($_POST['id']) && $_POST['id']) {
        // Update
        $id = (int)$_POST['id'];
        $sql = "UPDATE buses SET 
                bus_number = '$bus_number',
                license_plate = '$license_plate',
                bus_type = '$bus_type',
                total_seats = $total_seats,
                facilities = '$facilities',
                status = '$status'
                WHERE id = $id";
        
        if (query($sql)) {
            setAlert('success', 'Bus berhasil diupdate');
            redirect('buses.php');
        }
    } else {
        // Insert
        $sql = "INSERT INTO buses (bus_number, license_plate, bus_type, total_seats, facilities, status) 
                VALUES ('$bus_number', '$license_plate', '$bus_type', $total_seats, '$facilities', '$status')";
        
        if (query($sql)) {
            setAlert('success', 'Bus berhasil ditambahkan');
            redirect('buses.php');
        }
    }
}

// Get all buses
$buses = fetchAll("SELECT * FROM buses ORDER BY created_at DESC");

// Get bus for edit
$editBus = null;
if (isset($_GET['edit'])) {
    $editBus = fetchOne("SELECT * FROM buses WHERE id = " . (int)$_GET['edit']);
}

$pageTitle = 'Manajemen Bus';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-bus-front"></i> Manajemen Armada Bus</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#busModal">
                <i class="bi bi-plus-circle"></i> Tambah Bus
            </button>
        </div>
    </div>

    <?php showAlert(); ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nomor Bus</th>
                            <th>Plat Nomor</th>
                            <th>Jenis Bus</th>
                            <th>Kapasitas</th>
                            <th>Fasilitas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($buses)): ?>
                            <tr>
                                <td colspan="8" class="text-center">Belum ada data bus</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($buses as $bus): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= $bus['bus_number'] ?></strong></td>
                                    <td><?= $bus['license_plate'] ?></td>
                                    <td><?= $bus['bus_type'] ?></td>
                                    <td><?= $bus['total_seats'] ?> kursi</td>
                                    <td><small><?= $bus['facilities'] ?></small></td>
                                    <td>
                                        <?php if ($bus['status'] == 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php elseif ($bus['status'] == 'maintenance'): ?>
                                            <span class="badge bg-warning">Perawatan</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?= $bus['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?delete=<?= $bus['id'] ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Yakin ingin menghapus?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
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

<!-- Modal Add/Edit Bus -->
<div class="modal fade" id="busModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?= $editBus ? 'Edit Bus' : 'Tambah Bus' ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($editBus): ?>
                        <input type="hidden" name="id" value="<?= $editBus['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nomor Bus</label>
                        <input type="text" class="form-control" name="bus_number" 
                               value="<?= $editBus['bus_number'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Plat Nomor</label>
                        <input type="text" class="form-control" name="license_plate" 
                               value="<?= $editBus['license_plate'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis Bus</label>
                        <select class="form-select" name="bus_type" required>
                            <option value="">Pilih Jenis</option>
                            <option value="Executive" <?= ($editBus['bus_type'] ?? '') == 'Executive' ? 'selected' : '' ?>>Executive</option>
                            <option value="VIP" <?= ($editBus['bus_type'] ?? '') == 'VIP' ? 'selected' : '' ?>>VIP</option>
                            <option value="Ekonomi" <?= ($editBus['bus_type'] ?? '') == 'Ekonomi' ? 'selected' : '' ?>>Ekonomi</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kapasitas Kursi</label>
                        <input type="number" class="form-control" name="total_seats" 
                               value="<?= $editBus['total_seats'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fasilitas</label>
                        <textarea class="form-control" name="facilities" rows="3"><?= $editBus['facilities'] ?? '' ?></textarea>
                        <small class="text-muted">Contoh: AC, TV, WiFi, Snack</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active" <?= ($editBus['status'] ?? '') == 'active' ? 'selected' : '' ?>>Aktif</option>
                            <option value="maintenance" <?= ($editBus['status'] ?? '') == 'maintenance' ? 'selected' : '' ?>>Perawatan</option>
                            <option value="inactive" <?= ($editBus['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($editBus): ?>
<script>
    window.onload = function() {
        var modal = new bootstrap.Modal(document.getElementById('busModal'));
        modal.show();
    }
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>