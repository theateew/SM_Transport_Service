<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Prevent deleting self
    if ($id != $_SESSION['user_id']) {
        if (query("DELETE FROM users WHERE id = $id")) {
            setAlert('success', 'User berhasil dihapus');
        }
    } else {
        setAlert('danger', 'Tidak dapat menghapus akun sendiri');
    }
    redirect('users.php');
}

// Handle Toggle Status
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $user = fetchOne("SELECT status FROM users WHERE id = $id");
    $newStatus = $user['status'] == 'active' ? 'inactive' : 'active';
    
    if (query("UPDATE users SET status = '$newStatus' WHERE id = $id")) {
        setAlert('success', 'Status user berhasil diupdate');
    }
    redirect('users.php');
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = escape($_POST['username']);
    $email = escape($_POST['email']);
    $full_name = escape($_POST['full_name']);
    $phone = escape($_POST['phone']);
    $role = escape($_POST['role']);
    $status = escape($_POST['status']);
    
    if (isset($_POST['id']) && $_POST['id']) {
        // Update (without password)
        $id = (int)$_POST['id'];
        $sql = "UPDATE users SET 
                username = '$username',
                email = '$email',
                full_name = '$full_name',
                phone = '$phone',
                role = '$role',
                status = '$status'
                WHERE id = $id";
        
        // Update password if provided
        if (!empty($_POST['password'])) {
            $password = hashPassword($_POST['password']);
            $sql = "UPDATE users SET 
                    username = '$username',
                    email = '$email',
                    password = '$password',
                    full_name = '$full_name',
                    phone = '$phone',
                    role = '$role',
                    status = '$status'
                    WHERE id = $id";
        }
        
        if (query($sql)) {
            setAlert('success', 'User berhasil diupdate');
            redirect('users.php');
        }
    } else {
        // Insert (with password required)
        $password = hashPassword($_POST['password']);
        $sql = "INSERT INTO users (username, email, password, full_name, phone, role, status) 
                VALUES ('$username', '$email', '$password', '$full_name', '$phone', '$role', '$status')";
        
        if (query($sql)) {
            setAlert('success', 'User berhasil ditambahkan');
            redirect('users.php');
        } else {
            setAlert('danger', 'Gagal menambahkan user. Username atau email mungkin sudah digunakan.');
        }
    }
}

// Get filter
$filterRole = $_GET['role'] ?? 'all';
$searchQuery = $_GET['search'] ?? '';

// Build query
$whereClause = "1=1";
if ($filterRole != 'all') {
    $whereClause .= " AND role = '" . escape($filterRole) . "'";
}
if ($searchQuery) {
    $search = escape($searchQuery);
    $whereClause .= " AND (username LIKE '%$search%' OR full_name LIKE '%$search%' OR email LIKE '%$search%')";
}

// Get users
$users = fetchAll("
    SELECT u.*,
           COUNT(DISTINCT b.id) as total_bookings
    FROM users u
    LEFT JOIN bookings b ON u.id = b.user_id
    WHERE $whereClause
    GROUP BY u.id
    ORDER BY u.created_at DESC
");

// Get statistics
$stats = [
    'total' => countRows("SELECT * FROM users"),
    'admin' => countRows("SELECT * FROM users WHERE role = 'admin'"),
    'operator' => countRows("SELECT * FROM users WHERE role = 'operator'"),
    'passenger' => countRows("SELECT * FROM users WHERE role = 'passenger'")
];

// Get user for edit
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = fetchOne("SELECT * FROM users WHERE id = " . (int)$_GET['edit']);
}

$pageTitle = 'Manajemen Pengguna';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="fade-in">
                <i class="bi bi-people"></i> Manajemen Pengguna
            </h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal">
                <i class="bi bi-person-plus"></i> Tambah User
            </button>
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
                            <h6 class="text-muted">Total Users</h6>
                            <h3><?= $stats['total'] ?></h3>
                        </div>
                        <i class="bi bi-people-fill text-primary" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Admin</h6>
                            <h3 class="text-danger"><?= $stats['admin'] ?></h3>
                        </div>
                        <i class="bi bi-shield-check text-danger" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Operator</h6>
                            <h3 class="text-warning"><?= $stats['operator'] ?></h3>
                        </div>
                        <i class="bi bi-person-badge text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.3s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">Penumpang</h6>
                            <h3 class="text-success"><?= $stats['passenger'] ?></h3>
                        </div>
                        <i class="bi bi-person text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4 fade-in" style="animation-delay: 0.4s;">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="all" <?= $filterRole == 'all' ? 'selected' : '' ?>>Semua Role</option>
                        <option value="admin" <?= $filterRole == 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="operator" <?= $filterRole == 'operator' ? 'selected' : '' ?>>Operator</option>
                        <option value="passenger" <?= $filterRole == 'passenger' ? 'selected' : '' ?>>Penumpang</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <input type="text" name="search" class="form-control" 
                           placeholder="🔍 Cari username, nama, atau email..." value="<?= $searchQuery ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.5s;">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Pemesanan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Tidak ada data user</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= $user['username'] ?></strong>
                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge bg-info">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $user['full_name'] ?></td>
                                    <td><small><?= $user['email'] ?></small></td>
                                    <td><?= $user['phone'] ?? '-' ?></td>
                                    <td>
                                        <?php if ($user['role'] == 'admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                        <?php elseif ($user['role'] == 'operator'): ?>
                                            <span class="badge bg-warning text-dark">Operator</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Passenger</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?toggle_status=<?= $user['id'] ?>" 
                                           class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'secondary' ?> text-decoration-none">
                                            <?= ucfirst($user['status']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($user['role'] == 'passenger'): ?>
                                            <span class="badge bg-info"><?= $user['total_bookings'] ?> tiket</span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="?edit=<?= $user['id'] ?>" 
                                               class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?= $user['id'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Yakin ingin menghapus user ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php endif; ?>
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

<!-- Modal Add/Edit User -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus"></i>
                        <?= $editUser ? 'Edit User' : 'Tambah User' ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($editUser): ?>
                        <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" 
                               value="<?= $editUser['username'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="full_name" 
                               value="<?= $editUser['full_name'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?= $editUser['email'] ?? '' ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor HP</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?= $editUser['phone'] ?? '' ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" 
                               <?= !$editUser ? 'required' : '' ?>>
                        <?php if ($editUser): ?>
                            <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="admin" <?= ($editUser['role'] ?? '') == 'admin' ? 'selected' : '' ?>>
                                Admin
                            </option>
                            <option value="operator" <?= ($editUser['role'] ?? '') == 'operator' ? 'selected' : '' ?>>
                                Operator
                            </option>
                            <option value="passenger" <?= ($editUser['role'] ?? '') == 'passenger' ? 'selected' : '' ?>>
                                Passenger
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active" <?= ($editUser['status'] ?? 'active') == 'active' ? 'selected' : '' ?>>
                                Active
                            </option>
                            <option value="inactive" <?= ($editUser['status'] ?? '') == 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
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

<?php if ($editUser): ?>
<script>
    window.onload = function() {
        var modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>