<?php
session_start();
require_once 'connection.php';

// Pastikan hanya pelanggan yang log masuk boleh melihat janji temu sendiri
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] !== 'pelanggan') {
    header("Location: admin/dashboard.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$msg = $_GET['msg'] ?? '';
$notice = '';
$notice_class = 'msg-success';

if ($msg === 'booked') {
    $notice = "Tempahan janji temu anda berjaya dihantar dan kini berstatus Pending.";
} elseif ($msg === 'cancelled') {
    $notice = "Janji temu telah berjaya dibatalkan.";
} elseif ($msg === 'not_allowed') {
    $notice = "Janji temu ini tidak dibenarkan untuk dibatalkan.";
    $notice_class = 'msg-error';
} elseif ($msg === 'cancel_error') {
    $notice = "Pembatalan janji temu gagal diproses.";
    $notice_class = 'msg-error';
}

// Sokongan carian (Tarikh / Perkhidmatan) mengikut reka letak rujukan
$search_by = trim($_GET['search_by'] ?? '');
$search_q = trim($_GET['q'] ?? '');

$base_sql = "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status,
                    s.service_name, s.price, s.duration
             FROM appointments a
             INNER JOIN services s ON a.service_id = s.service_id
             WHERE a.user_id = ?";

if ($search_by === 'tarikh' && $search_q !== '') {
    $stmt = mysqli_prepare($conn, $base_sql . " AND a.appointment_date = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
    mysqli_stmt_bind_param($stmt, "is", $user_id, $search_q);
} elseif ($search_by === 'perkhidmatan' && $search_q !== '') {
    $like_q = '%' . $search_q . '%';
    $stmt = mysqli_prepare($conn, $base_sql . " AND s.service_name LIKE ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
    mysqli_stmt_bind_param($stmt, "is", $user_id, $like_q);
} else {
    $stmt = mysqli_prepare($conn, $base_sql . " ORDER BY a.appointment_date DESC, a.appointment_time DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = "Senarai Janji Temu - BookMyShine";
$active_nav = "appointments";
$base_path = "";
require_once 'includes/header.php';
?>

<h1 class="page-heading">Senarai Janji Temu</h1>

<?php if ($notice !== ''): ?>
    <div class="msg-box <?php echo $notice_class; ?>"><?php echo htmlspecialchars($notice); ?></div>
<?php endif; ?>

<form method="GET" action="appointments.php" class="toolbar-center">
    <select name="search_by" id="search_by" aria-label="Pilih Kategori Carian">
        <option value="">- Pilih Carian -</option>
        <option value="tarikh" <?php echo $search_by === 'tarikh' ? 'selected' : ''; ?>>Tarikh (YYYY-MM-DD)</option>
        <option value="perkhidmatan" <?php echo $search_by === 'perkhidmatan' ? 'selected' : ''; ?>>Perkhidmatan</option>
    </select>
    <span>:</span>
    <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="Masukkan kata carian atau tarikh...">
    <button type="submit" class="btn-small">Cari</button>
    <?php if ($search_by !== '' || $search_q !== ''): ?>
        <a href="appointments.php" class="btn btn-outline btn-small">Reset</a>
    <?php endif; ?>
</form>

<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>No. Janji Temu</th>
                <th>Tarikh / Masa</th>
                <th>Perkhidmatan Dipilih</th>
                <th>Jumlah Harga</th>
                <th>Status</th>
                <th>Tindakan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><strong>BMS<?php echo str_pad((string)(int)$row['appointment_id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                        <td>
                            <?php echo date('Y-m-d', strtotime($row['appointment_date'])); ?><br>
                            <small><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['service_name']); ?></strong><br>
                            <small><?php echo (int)$row['duration']; ?> minit</small>
                        </td>
                        <td>RM <?php echo number_format((float)$row['price'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo htmlspecialchars($row['status']); ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['status'] === 'Pending' || $row['status'] === 'Approved'): ?>
                                <form method="POST" action="cancel.php" class="inline-form" onsubmit="return confirm('Adakah anda pasti mahu membatalkan janji temu ini?');">
                                    <input type="hidden" name="appointment_id" value="<?php echo (int)$row['appointment_id']; ?>">
                                    <button type="submit" class="icon-btn icon-btn-danger" title="Batalkan Janji Temu" aria-label="Batalkan Janji Temu">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                            <path d="M10 11v6"/>
                                            <path d="M14 11v6"/>
                                            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                        </svg>
                                    </button>
                                </form>
                            <?php else: ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Tiada rekod janji temu ditemui.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-bottom-actions">
    <a href="booking.php" class="btn btn-primary">Buat Janji Temu Baharu</a>
</div>

<?php
mysqli_stmt_close($stmt);
require_once 'includes/footer.php';
?>
