<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

startSession();
checkRole(['admin']);

// Handle status update
if (isset($_POST['update_status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $new_status = escape($_POST['new_status']);
    
    if (query("UPDATE bookings SET booking_status = '$new_status' WHERE id = $booking_id")) {
        // If cancelled, free the seat
        if ($new_status == 'cancelled') {
            $booking = fetchOne("SELECT seat_id, schedule_id FROM bookings WHERE id = $booking_id");
            query("UPDATE seats SET status = 'available' WHERE id = " . $booking['seat_id']);
            query("UPDATE schedules SET available_seats = available_seats + 1 WHERE id = " . $booking['schedule_id']);
        }
        
        setAlert('success', 'Status booking berhasil diupdate');
    }
    redirect('bookings.php');
}

// Get filter
$filterStatus = $_GET['status'] ?? 'all';
$filterDate = $_GET['date'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Build query
$whereClause = "1=1";
if ($filterStatus != 'all') {
    $whereClause .= " AND b.booking_status = '" . escape($filterStatus) . "'";
}
if ($filterDate) {
    $whereClause .= " AND s.departure_date = '" . escape($filterDate) . "'";
}
if ($searchQuery) {
    $search = escape($searchQuery);
    $whereClause .= " AND (b.booking_code LIKE '%$search%' 
                      OR b.passenger_name LIKE '%$search%' 
                      OR b.passenger_phone LIKE '%$search%')";
}

// Get bookings
$bookings = fetchAll("
    SELECT b.*, 
           s.departure_date, s.departure_time, s.price,
           r.origin_city, r.destination_city,
           bu.bus_number, se.seat_number,
           u.full_name as user_name,
           p.payment_status, p.payment_method,
           t.ticket_code
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bu ON s.bus_id = bu.id
    JOIN seats se ON b.seat_id = se.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN payments p ON b.id = p.booking_id
    LEFT JOIN tickets t ON b.id = t.booking_id
    WHERE $whereClause
    ORDER BY b.created_at DESC
    LIMIT 100
");

// Get statistics
$stats = [
    'all' => countRows("SELECT * FROM bookings"),
    'pending' => countRows("SELECT * FROM bookings WHERE booking_status = 'pending'"),
    'confirmed' => countRows("SELECT * FROM bookings WHERE booking_status = 'confirmed'"),
    'cancelled' => countRows("SELECT * FROM bookings WHERE booking_status = 'cancelled'")
];

$pageTitle = 'Manajemen Pemesanan';
include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2 class="fade-in">
                <i class="bi bi-ticket-perforated"></i> Manajemen Pemesanan
            </h2>
        </div>
    </div>

    <?php showAlert(); ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Pemesanan</h6>
                            <h3 class="mb-0"><?= $stats['all'] ?></h3>
                        </div>
                        <i class="bi bi-receipt text-primary" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.1s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Menunggu Bayar</h6>
                            <h3 class="mb-0 text-warning"><?= $stats['pending'] ?></h3>
                        </div>
                        <i class="bi bi-clock-history text-warning" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.2s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Dikonfirmasi</h6>
                            <h3 class="mb-0 text-success"><?= $stats['confirmed'] ?></h3>
                        </div>
                        <i class="bi bi-check-circle text-success" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.3s;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Dibatalkan</h6>
                            <h3 class="mb-0 text-danger"><?= $stats['cancelled'] ?></h3>
                        </div>
                        <i class="bi bi-x-circle text-danger" style="font-size: 2.5rem; opacity: 0.3;"></i>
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
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" <?= $filterStatus == 'all' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="pending" <?= $filterStatus == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="confirmed" <?= $filterStatus == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="cancelled" <?= $filterStatus == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Keberangkatan</label>
                    <input type="date" name="date" class="form-control" value="<?= $filterDate ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Kode booking, nama, atau nomor HP" value="<?= $searchQuery ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label d-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bookings Table -->
    <div class="card border-0 shadow-sm fade-in" style="animation-delay: 0.5s;">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> Daftar Pemesanan</h5>
        </div>
        <div class="card-body">
            <?php if (empty($bookings)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-3">Tidak ada data pemesanan</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Kode Booking</th>
                                <th>Penumpang</th>
                                <th>Rute & Jadwal</th>
                                <th>Bus & Kursi</th>
                                <th>Harga</th>
                                <th>Pembayaran</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong><?= $booking['booking_code'] ?></strong><br>
                                        <small class="text-muted">
                                            <?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= $booking['passenger_name'] ?></strong><br>
                                        <small class="text-muted">
                                            <i class="bi bi-telephone"></i> <?= $booking['passenger_phone'] ?>
                                        </small><br>
                                        <small class="text-muted">
                                            <i class="bi bi-person"></i> <?= $booking['user_name'] ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= $booking['origin_city'] ?> → <?= $booking['destination_city'] ?></strong><br>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar"></i> <?= formatTanggal($booking['departure_date']) ?><br>
                                            <i class="bi bi-clock"></i> <?= formatWaktu($booking['departure_time']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <i class="bi bi-bus-front"></i> <?= $booking['bus_number'] ?><br>
                                        <span class="badge bg-warning text-dark">Kursi <?= $booking['seat_number'] ?></span>
                                    </td>
                                    <td>
                                        <strong class="text-success"><?= formatRupiah($booking['total_price']) ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($booking['payment_status'] == 'success'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php elseif ($booking['payment_status'] == 'pending'): ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Belum Bayar</span>
                                        <?php endif; ?>
                                        <br>
                                        <small class="text-muted"><?= ucfirst($booking['payment_method'] ?? '-') ?></small>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                            <select name="new_status" class="form-select form-select-sm" 
                                                    onchange="if(confirm('Update status?')) this.form.submit()">
                                                <option value="pending" <?= $booking['booking_status'] == 'pending' ? 'selected' : '' ?>>
                                                    Pending
                                                </option>
                                                <option value="confirmed" <?= $booking['booking_status'] == 'confirmed' ? 'selected' : '' ?>>
                                                    Confirmed
                                                </option>
                                                <option value="cancelled" <?= $booking['booking_status'] == 'cancelled' ? 'selected' : '' ?>>
                                                    Cancelled
                                                </option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                                data-bs-target="#detailModal<?= $booking['id'] ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Detail Modal -->
                                <div class="modal fade" id="detailModal<?= $booking['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">
                                                    <i class="bi bi-receipt"></i> Detail Pemesanan
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6>Informasi Pemesanan</h6>
                                                        <table class="table table-borderless table-sm">
                                                            <tr>
                                                                <td>Kode Booking:</td>
                                                                <td><strong><?= $booking['booking_code'] ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Kode Tiket:</td>
                                                                <td><strong><?= $booking['ticket_code'] ?? '-' ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Tipe:</td>
                                                                <td><?= ucfirst($booking['booking_type']) ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Tanggal Pesan:</td>
                                                                <td><?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?></td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Informasi Penumpang</h6>
                                                        <table class="table table-borderless table-sm">
                                                            <tr>
                                                                <td>Nama:</td>
                                                                <td><strong><?= $booking['passenger_name'] ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <td>No. HP:</td>
                                                                <td><?= $booking['passenger_phone'] ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Email:</td>
                                                                <td><?= $booking['passenger_email'] ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>User:</td>
                                                                <td><?= $booking['user_name'] ?></td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </div>
                                                <hr>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6>Detail Perjalanan</h6>
                                                        <table class="table table-borderless table-sm">
                                                            <tr>
                                                                <td>Rute:</td>
                                                                <td><strong><?= $booking['origin_city'] ?> → <?= $booking['destination_city'] ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Tanggal:</td>
                                                                <td><?= formatTanggal($booking['departure_date']) ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Jam:</td>
                                                                <td><?= formatWaktu($booking['departure_time']) ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Bus:</td>
                                                                <td><?= $booking['bus_number'] ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Kursi:</td>
                                                                <td><span class="badge bg-warning text-dark">No. <?= $booking['seat_number'] ?></span></td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Pembayaran</h6>
                                                        <table class="table table-borderless table-sm">
                                                            <tr>
                                                                <td>Harga:</td>
                                                                <td><strong class="text-success"><?= formatRupiah($booking['total_price']) ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Metode:</td>
                                                                <td><?= ucfirst($booking['payment_method'] ?? '-') ?></td>
                                                            </tr>
                                                            <tr>
                                                                <td>Status:</td>
                                                                <td>
                                                                    <?php if ($booking['payment_status'] == 'success'): ?>
                                                                        <span class="badge bg-success">Lunas</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-warning">Pending</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>