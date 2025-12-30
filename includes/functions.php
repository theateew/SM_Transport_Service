<?php
// Session Management
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Cek role user
function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        header('Location: ../auth/login.php');
        exit;
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: ../index.php');
        exit;
    }
}

// Generate Booking Code
function generateBookingCode() {
    return 'BK' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

// Generate Ticket Code
function generateTicketCode() {
    return 'TK' . date('Ymd') . strtoupper(substr(uniqid(), -8));
}

// Format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Format Tanggal Indonesia
function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $pecah = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

// Format Waktu
function formatWaktu($waktu) {
    return date('H:i', strtotime($waktu));
}

// Upload File
function uploadFile($file, $targetDir = '../uploads/') {
    $fileName = time() . '_' . basename($file['name']);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    
    // Validasi tipe file
    $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan'];
    }
    
    // Validasi ukuran file (max 5MB)
    if ($file['size'] > 5000000) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar'];
    }
    
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => true, 'filename' => $fileName];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file'];
}

// Generate QR Code (Simple Version - menggunakan API)
function generateQRCode($data) {
    $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($data);
    return $qrCodeUrl;
}

// Sanitize Input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Alert Messages
function setAlert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function showAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo '<div class="alert alert-' . $alert['type'] . ' alert-dismissible fade show" role="alert">
                ' . $alert['message'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
        unset($_SESSION['alert']);
    }
}

// Redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Get User Info
function getUserInfo($userId) {
    $sql = "SELECT * FROM users WHERE id = " . (int)$userId;
    return fetchOne($sql);
}

// Check Seat Availability
function isSeatAvailable($scheduleId, $seatNumber) {
    $sql = "SELECT status FROM seats 
            WHERE schedule_id = " . (int)$scheduleId . " 
            AND seat_number = " . (int)$seatNumber;
    $seat = fetchOne($sql);
    return $seat && $seat['status'] == 'available';
}

// Update Seat Status
function updateSeatStatus($seatId, $status) {
    $sql = "UPDATE seats SET status = '" . escape($status) . "' 
            WHERE id = " . (int)$seatId;
    return query($sql);
}

// Create Seats for Schedule
function createSeatsForSchedule($scheduleId, $totalSeats) {
    for ($i = 1; $i <= $totalSeats; $i++) {
        $sql = "INSERT INTO seats (schedule_id, seat_number) 
                VALUES (" . (int)$scheduleId . ", $i)";
        query($sql);
    }
}

// Get Dashboard Stats (Admin)
function getDashboardStats() {
    $stats = [];
    
    // Total bookings today
    $sql = "SELECT COUNT(*) as total FROM bookings 
            WHERE DATE(created_at) = CURDATE()";
    $result = fetchOne($sql);
    $stats['bookings_today'] = $result['total'];
    
    // Total passengers today
    $sql = "SELECT COUNT(*) as total FROM bookings 
            WHERE DATE(created_at) = CURDATE() 
            AND booking_status = 'confirmed'";
    $result = fetchOne($sql);
    $stats['passengers_today'] = $result['total'];
    
    // Active buses
    $sql = "SELECT COUNT(*) as total FROM buses WHERE status = 'active'";
    $result = fetchOne($sql);
    $stats['active_buses'] = $result['total'];
    
    // Today's schedules
    $sql = "SELECT COUNT(*) as total FROM schedules 
            WHERE departure_date = CURDATE() 
            AND status != 'cancelled'";
    $result = fetchOne($sql);
    $stats['schedules_today'] = $result['total'];
    
    // Revenue today
    $sql = "SELECT SUM(payment_amount) as total FROM payments 
            WHERE DATE(payment_date) = CURDATE() 
            AND payment_status = 'success'";
    $result = fetchOne($sql);
    $stats['revenue_today'] = $result['total'] ?? 0;
    
    return $stats;
}

// Send Notification
function sendNotification($userId, $title, $message, $type = 'info') {
    $sql = "INSERT INTO notifications (user_id, title, message, type) 
            VALUES (" . (int)$userId . ", '" . escape($title) . "', 
                    '" . escape($message) . "', '" . escape($type) . "')";
    return query($sql);
}

// Password Hash (gunakan password_hash di production)
function hashPassword($password) {
    return md5($password); // Ganti dengan password_hash($password, PASSWORD_DEFAULT) untuk keamanan lebih baik
}

// Verify Password
function verifyPassword($password, $hash) {
    return md5($password) === $hash; // Ganti dengan password_verify($password, $hash) jika menggunakan password_hash
}
?>