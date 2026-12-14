<?php
session_start();
require_once '../connection.php';

// Kawalan akses: hanya pentadbir dibenarkan mengurus janji temu pelanggan
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$allowed_statuses = ['Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled'];
$error = '';
$notice = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $notice = "Status janji temu berjaya dikemas kini.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = (int)($_POST['appointment_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');

    if ($appointment_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
        $error = "Data kemas kini status tidak sah.";
    } else {
        // Ambil butiran janji temu semasa untuk semakan konflik slot masa
        $cur_stmt = mysqli_prepare($conn, "SELECT service_id, appointment_date, appointment_time, status FROM appointments WHERE appointment_id = ? LIMIT 1");
        mysqli_stmt_bind_param($cur_stmt, "i", $appointment_id);
        mysqli_stmt_execute($cur_stmt);
        $cur_res = mysqli_stmt_get_result($cur_stmt);
        $current_appt = mysqli_fetch_assoc($cur_res);
        mysqli_stmt_close($cur_stmt);

        if (!$current_appt) {
            $error = "Rekod janji temu tidak dijumpai.";
        } else {
            $conflict = false;

            // Jika status aktif dipilih (Pending/Approved/Completed), pastikan tiada tempahan aktif lain pada slot sama
            if (in_array($new_status, ['Pending', 'Approved', 'Completed'], true)) {
                $dup_stmt = mysqli_prepare(
                    $conn,
                    "SELECT appointment_id FROM appointments
                     WHERE service_id = ? AND appointment_date = ? AND appointment_time = ?
                     AND appointment_id != ? AND status NOT IN ('Rejected', 'Cancelled')
                     LIMIT 1"
                );
                mysqli_stmt_bind_param(
                    $dup_stmt,
                    "issi",
                    $current_appt['service_id'],
                    $current_appt['appointment_date'],
                    $current_appt['appointment_time'],
                    $appointment_id
                );
                mysqli_stmt_execute($dup_stmt);
                mysqli_stmt_store_result($dup_stmt);
                if (mysqli_stmt_num_rows($dup_stmt) > 0) {
                    $conflict = true;
                }
                mysqli_stmt_close($dup_stmt);
            }

            if ($conflict) {
                $error = "Tidak boleh mengaktifkan status kerana slot masa tersebut sudah ditempah oleh pelanggan lain.";
            } else {
                $upd_stmt = mysqli_prepare($conn, "UPDATE appointments SET status = ? WHERE appointment_id = ?");
                mysqli_stmt_bind_param($upd_stmt, "si", $new_status, $appointment_id);
                if (mysqli_stmt_execute($upd_stmt)) {
                    mysqli_stmt_close($upd_stmt);
                    $filter_redirect = isset($_POST['filter_status']) && in_array($_POST['filter_status'], $allowed_statuses, true)
                        ? "&filter=" . urlencode($_POST['filter_status'])
                        : "";
                    header("Location: appointments.php?msg=updated" . $filter_redirect);
                    exit();
                } else {
                    mysqli_stmt_close($upd_stmt);
                    $error = "Gagal mengemas kini status janji temu.";
                }
            }
        }
    }
}

// Tapis status & carian (Tarikh / Perkhidmatan / Pelanggan)
$filter = trim($_GET['filter'] ?? '');
$use_filter = in_array($filter, $allowed_statuses, true);
$search_by = trim($_GET['search_by'] ?? '');
$search_q = trim($_GET['q'] ?? '');

$conditions = [];
$params = [];
$types = '';

if ($use_filter) {
    $conditions[] = "a.status = ?";
    $params[] = $filter;
    $types .= 's';
}
if ($search_by === 'tarikh' && $search_q !== '') {
    $conditions[] = "a.appointment_date = ?";
    $params[] = $search_q;
    $types .= 's';
} elseif ($search_by === 'perkhidmatan' && $search_q !== '') {
    $conditions[] = "s.service_name LIKE ?";
    $params[] = '%' . $search_q . '%';
    $types .= 's';
} elseif ($search_by === 'pelanggan' && $search_q !== '') {
    $conditions[] = "u.name LIKE ?";
    $params[] = '%' . $search_q . '%';
    $types .= 's';
}

$sql = "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status,
               u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
               s.service_name, s.price, s.duration
        FROM appointments a
        INNER JOIN users u ON a.user_id = u.user_id
        INNER JOIN services s ON a.service_id = s.service_id";

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = "Senarai Janji Temu - BookMyShine";
$active_nav = "appointments";
$base_path = "../";
require_once '../includes/header.php';
?>

<h1 class="page-heading">Senarai Janji Temu</h1>

<?php if ($notice !== ''): ?>
    <div class="msg-box msg-success"><strong>Berjaya:</strong> <?php echo htmlspecialchars($notice); ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="msg-box msg-error"><strong>Ralat:</strong> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<form method="GET" action="appointments.php" class="toolbar-center">
    <?php if ($use_filter): ?>
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
    <?php endif; ?>
    <select name="search_by" aria-label="Pilih Kategori Carian">
        <option value="">- Pilih Carian -</option>
        <option value="tarikh" <?php echo $search_by === 'tarikh' ? 'selected' : ''; ?>>Tarikh (YYYY-MM-DD)</option>
        <option value="perkhidmatan" <?php echo $search_by === 'perkhidmatan' ? 'selected' : ''; ?>>Perkhidmatan</option>
        <option value="pelanggan" <?php echo $search_by === 'pelanggan' ? 'selected' : ''; ?>>Nama Pelanggan</option>
    </select>
    <span>:</span>
    <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="Masukkan kata carian atau tarikh...">
    <button type="submit" class="btn-small">Cari</button>
    <?php if ($search_by !== '' || $search_q !== '' || $use_filter): ?>
        <a href="appointments.php" class="btn btn-outline btn-small">Reset</a>
    <?php endif; ?>
</form>

<div class="filter-pills">
    <a href="appointments.php" class="filter-pill <?php echo !$use_filter ? 'active' : ''; ?>">Semua</a>
    <?php foreach ($allowed_statuses as $st): ?>
        <a href="appointments.php?filter=<?php echo urlencode($st); ?>" class="filter-pill <?php echo $filter === $st ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($st); ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>No. Janji Temu</th>
                <th>Tarikh / Masa</th>
                <th>Perkhidmatan Dipilih</th>
                <th>Jumlah Harga</th>
                <th>Nama Pelanggan</th>
                <th>Status</th>
                <th class="no-print">Tindakan</th>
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
                            <strong><?php echo htmlspecialchars($row['customer_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($row['customer_phone']); ?></small>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo htmlspecialchars($row['status']); ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                        <td class="no-print">
                            <div class="action-icons" style="flex-wrap: wrap;">
                                <?php if ($row['status'] === 'Pending'): ?>
                                    <form method="POST" action="appointments.php" class="inline-form">
                                        <input type="hidden" name="appointment_id" value="<?php echo (int)$row['appointment_id']; ?>">
                                        <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter); ?>">
                                        <input type="hidden" name="status" value="Approved">
                                        <button type="submit" class="icon-btn icon-btn-success" title="Luluskan" aria-label="Luluskan">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        </button>
                                    </form>
                                    <form method="POST" action="appointments.php" class="inline-form">
                                        <input type="hidden" name="appointment_id" value="<?php echo (int)$row['appointment_id']; ?>">
                                        <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter); ?>">
                                        <input type="hidden" name="status" value="Rejected">
                                        <button type="submit" class="icon-btn icon-btn-danger" title="Tolak" aria-label="Tolak">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="18" y1="6" x2="6" y2="18"/>
                                                <line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" action="appointments.php" class="inline-form">
                                    <input type="hidden" name="appointment_id" value="<?php echo (int)$row['appointment_id']; ?>">
                                    <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter); ?>">
                                    <select name="status" class="inline-select" aria-label="Tukar Status">
                                        <?php foreach ($allowed_statuses as $st): ?>
                                            <option value="<?php echo htmlspecialchars($st); ?>" <?php echo ($row['status'] === $st) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($st); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-small">Kemas Kini</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">Tiada rekod janji temu ditemui.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-bottom-actions">
    <button type="button" class="btn btn-outline btn-small" onclick="window.print();">Cetak</button>
</div>

<?php
mysqli_stmt_close($stmt);
require_once '../includes/footer.php';
?>
