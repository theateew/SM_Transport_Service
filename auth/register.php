<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();

// Process Registration
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = escape($_POST['username']);
    $email = escape($_POST['email']);
    $full_name = escape($_POST['full_name']);
    $phone = escape($_POST['phone']);
    $password = hashPassword($_POST['password']);
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    $errors = [];
    
    if ($_POST['password'] != $confirm_password) {
        $errors[] = 'Password dan konfirmasi password tidak cocok';
    }
    
    // Cek username sudah ada
    $check = fetchOne("SELECT id FROM users WHERE username = '$username'");
    if ($check) {
        $errors[] = 'Username sudah digunakan';
    }
    
    // Cek email sudah ada
    $check = fetchOne("SELECT id FROM users WHERE email = '$email'");
    if ($check) {
        $errors[] = 'Email sudah terdaftar';
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO users (username, email, password, full_name, phone, role) 
                VALUES ('$username', '$email', '$password', '$full_name', '$phone', 'passenger')";
        
        if (query($sql)) {
            setAlert('success', 'Registrasi berhasil! Silakan login.');
            redirect('login.php');
        } else {
            $errors[] = 'Gagal melakukan registrasi. Coba lagi.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 0;
        }
        .register-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card register-card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-person-plus-fill text-primary" style="font-size: 3rem;"></i>
                            <h3 class="mt-3">Registrasi Penumpang</h3>
                            <p class="text-muted">Buat akun untuk memesan tiket bus</p>
                        </div>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= $error ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="full_name" 
                                       value="<?= $_POST['full_name'] ?? '' ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" name="username" 
                                           value="<?= $_POST['username'] ?? '' ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nomor HP</label>
                                    <input type="text" class="form-control" name="phone" 
                                           value="<?= $_POST['phone'] ?? '' ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?= $_POST['email'] ?? '' ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" 
                                           minlength="6" required>
                                    <small class="text-muted">Min. 6 karakter</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Konfirmasi Password</label>
                                    <input type="password" class="form-control" name="confirm_password" required>
                                </div>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    Saya setuju dengan syarat dan ketentuan
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="bi bi-check-circle"></i> Daftar
                            </button>

                            <div class="text-center">
                                <p class="mb-0">Sudah punya akun? 
                                    <a href="login.php">Login di sini</a>
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>