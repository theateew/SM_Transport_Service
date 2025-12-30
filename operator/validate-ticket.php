<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['operator']);

$ticketInfo = null;
$error = null;

// Process validation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = escape($_POST['ticket_code']);
    
    // Check in tickets table or bookings table
    $ticket = fetchOne("
        SELECT t.*, b.booking_code, b.passenger_name, b.passenger_phone,
               s.departure_date, s.departure_time,
               r.origin_city, r.destination_city,
               bu.bus_number, se.seat_number, b.booking_status
        FROM tickets t
        JOIN bookings b ON t.booking_id = b.id
        JOIN schedules s ON b.schedule_id = s.id
        JOIN routes r ON s.route_id = r.id
        JOIN buses bu ON s.bus_id = bu.id
        JOIN seats se ON b.seat_id = se.id
        WHERE t.ticket_code = '$code' OR b.booking_code = '$code'
    ");
    
    if ($ticket) {
        if ($ticket['booking_status'] == 'cancelled') {
            $error = 'Tiket telah dibatalkan!';
        } elseif ($ticket['is_used']) {
            $error = 'Tiket sudah pernah digunakan pada ' . date('d/m/Y H:i', strtotime($ticket['used_at']));
        } elseif (strtotime($ticket['departure_date']) < strtotime(date('Y-m-d'))) {
            $error = 'Tiket sudah kadaluarsa!';
        } else {
            $ticketInfo = $ticket;
            
            // If confirm validation
            if (isset($_POST['confirm_validate'])) {
                query("UPDATE tickets SET is_used = 1, used_at = NOW(), validated_by = " . $_SESSION['user_id'] . " 
                       WHERE id = " . $ticket['id']);
                
                setAlert('success', 'Tiket berhasil divalidasi!');
                redirect('validate-ticket.php');
            }
        }
    } else {
        $error = 'Tiket tidak ditemukan!';
    }
}

$pageTitle = 'Validasi Tiket';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-qr-code-scan"></i> Validasi Tiket
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Validasi Tiket</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php showAlert(); ?>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Scan Form -->
            <div class="card mb-4 fade-in">
                <div class="card-body text-center py-5">
                    <i class="bi bi-qr-code-scan" style="font-size: 5rem; color: #667eea;"></i>
                    <h4 class="mt-3 mb-4">Scan atau Masukkan Kode Tiket</h4>
                    
                    <form method="POST" class="row g-3 justify-content-center">
                        <div class="col-md-8">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text">
                                    <i class="bi bi-upc-scan"></i>
                                </span>
                                <input type="text" class="form-control" name="ticket_code" 
                                       placeholder="Masukkan kode booking atau tiket" 
                                       autofocus required>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Cek
                                </button>
                            </div>
                            <small class="text-muted">
                                Format: BK20240101XXXXXX atau TK20240101XXXXXXXX
                            </small>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-permanent fade-in">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-x-circle-fill fs-2 me-3"></i>
                        <div>
                            <h5 class="mb-0">Validasi Gagal!</h5>
                            <p class="mb-0"><?= $error ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Ticket Info -->
            <?php if ($ticketInfo): ?>
                <div class="card border-success fade-in">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-check-circle"></i> Tiket Valid
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3">INFORMASI PENUMPANG</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Nama</strong></td>
                                        <td><?= $ticketInfo['passenger_name'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>No. HP</strong></td>
                                        <td><?= $ticketInfo['passenger_phone'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kode Booking</strong></td>
                                        <td><span class="badge bg-primary"><?= $ticketInfo['booking_code'] ?></span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kode Tiket</strong></td>
                                        <td><span class="badge bg-info"><?= $ticketInfo['ticket_code'] ?></span></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted mb-3">DETAIL PERJALANAN</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%"><strong>Rute</strong></td>
                                        <td>
                                            <?= $ticketInfo['origin_city'] ?><br>
                                            <i class="bi bi-arrow-down"></i><br>
                                            <?= $ticketInfo['destination_city'] ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Tanggal</strong></td>
                                        <td><?= formatTanggal($ticketInfo['departure_date']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Jam</strong></td>
                                        <td><?= formatWaktu($ticketInfo['departure_time']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Bus</strong></td>
                                        <td><?= $ticketInfo['bus_number'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kursi</strong></td>
                                        <td><span class="badge bg-warning text-dark">No. <?= $ticketInfo['seat_number'] ?></span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <hr>

                        <div class="text-center">
                            <form method="POST">
                                <input type="hidden" name="ticket_code" value="<?= $ticketInfo['ticket_code'] ?>">
                                <input type="hidden" name="confirm_validate" value="1">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="bi bi-check-circle-fill"></i> Validasi & Izinkan Naik
                                </button>
                                <a href="validate-ticket.php" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-arrow-left"></i> Batal
                                </a>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Recent Validations -->
            <div class="card mt-4 fade-in" style="animation-delay: 0.2s;">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history"></i> Validasi Terbaru
                    </h5>
                </div>
                <div class="card-body">
                    <?php 
                    $recentValidations = fetchAll("
                        SELECT t.*, b.booking_code, b.passenger_name,
                               r.origin_city, r.destination_city, bu.bus_number
                        FROM tickets t
                        JOIN bookings b ON t.booking_id = b.id
                        JOIN schedules s ON b.schedule_id = s.id
                        JOIN routes r ON s.route_id = r.id
                        JOIN buses bu ON s.bus_id = bu.id
                        WHERE t.validated_by = " . $_SESSION['user_id'] . "
                        AND DATE(t.used_at) = CURDATE()
                        ORDER BY t.used_at DESC
                        LIMIT 10
                    ");
                    ?>
                    
                    <?php if (empty($recentValidations)): ?>
                        <p class="text-center text-muted">Belum ada validasi hari ini</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Kode</th>
                                        <th>Penumpang</th>
                                        <th>Rute</th>
                                        <th>Bus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentValidations as $val): ?>
                                        <tr>
                                            <td><?= date('H:i', strtotime($val['used_at'])) ?></td>
                                            <td><small><?= $val['booking_code'] ?></small></td>
                                            <td><?= $val['passenger_name'] ?></td>
                                            <td><small><?= $val['origin_city'] ?> → <?= $val['destination_city'] ?></small></td>
                                            <td><?= $val['bus_number'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>