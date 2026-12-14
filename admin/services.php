<?php
session_start();
require_once '../connection.php';

// Kawalan akses: hanya pentadbir dibenarkan mengurus perkhidmatan
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$error = '';
$notice = '';

$msg = $_GET['msg'] ?? '';
if ($msg === 'added') {
    $notice = "Perkhidmatan baharu berjaya ditambah.";
} elseif ($msg === 'updated') {
    $notice = "Maklumat perkhidmatan berjaya dikemas kini.";
} elseif ($msg === 'deleted') {
    $notice = "Perkhidmatan berjaya dipadam.";
}

// Mod sunting jika parameter edit dihantar
$edit_service = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = mysqli_prepare($conn, "SELECT service_id, service_name, description, price, duration FROM services WHERE service_id = ? LIMIT 1");
    mysqli_stmt_bind_param($edit_stmt, "i", $edit_id);
    mysqli_stmt_execute($edit_stmt);
    $edit_res = mysqli_stmt_get_result($edit_stmt);
    $edit_service = mysqli_fetch_assoc($edit_res);
    mysqli_stmt_close($edit_stmt);
}

$service_name = $edit_service['service_name'] ?? '';
$description = $edit_service['description'] ?? '';
$price = $edit_service['price'] ?? '';
$duration = $edit_service['duration'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $service_name = trim($_POST['service_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price_raw = trim($_POST['price'] ?? '');
        $duration_raw = trim($_POST['duration'] ?? '');

        if ($service_name === '' || $description === '' || $price_raw === '' || $duration_raw === '') {
            $error = "Sila lengkapkan semua maklumat perkhidmatan.";
        } elseif (!is_numeric($price_raw) || (float)$price_raw <= 0) {
            $error = "Harga mestilah nombor lebih daripada 0.";
        } elseif (!ctype_digit($duration_raw) || (int)$duration_raw <= 0) {
            $error = "Tempoh masa (minit) mestilah nombor bulat positif.";
        } else {
            $price_val = (float)$price_raw;
            $duration_val = (int)$duration_raw;

            if ($action === 'add') {
                $ins_stmt = mysqli_prepare($conn, "INSERT INTO services (service_name, description, price, duration) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins_stmt, "ssdi", $service_name, $description, $price_val, $duration_val);
                if (mysqli_stmt_execute($ins_stmt)) {
                    mysqli_stmt_close($ins_stmt);
                    header("Location: services.php?msg=added");
                    exit();
                } else {
                    mysqli_stmt_close($ins_stmt);
                    $error = "Gagal menambah perkhidmatan.";
                }
            } else {
                $update_id = (int)($_POST['service_id'] ?? 0);
                if ($update_id <= 0) {
                    $error = "ID perkhidmatan tidak sah.";
                } else {
                    $upd_stmt = mysqli_prepare($conn, "UPDATE services SET service_name = ?, description = ?, price = ?, duration = ? WHERE service_id = ?");
                    mysqli_stmt_bind_param($upd_stmt, "ssdii", $service_name, $description, $price_val, $duration_val, $update_id);
                    if (mysqli_stmt_execute($upd_stmt)) {
                        mysqli_stmt_close($upd_stmt);
                        header("Location: services.php?msg=updated");
                        exit();
                    } else {
                        mysqli_stmt_close($upd_stmt);
                        $error = "Gagal mengemas kini perkhidmatan.";
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $delete_id = (int)($_POST['service_id'] ?? 0);
        if ($delete_id <= 0) {
            $error = "ID perkhidmatan tidak sah.";
        } else {
            // Semak integriti data: elak memadam perkhidmatan yang masih mempunyai rekod janji temu
            $chk_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS jumlah FROM appointments WHERE service_id = ?");
            mysqli_stmt_bind_param($chk_stmt, "i", $delete_id);
            mysqli_stmt_execute($chk_stmt);
            $chk_res = mysqli_stmt_get_result($chk_stmt);
            $chk_row = mysqli_fetch_assoc($chk_res);
            mysqli_stmt_close($chk_stmt);

            if ($chk_row && (int)$chk_row['jumlah'] > 0) {
                $error = "Perkhidmatan ini tidak boleh dipadam kerana masih digunakan dalam rekod janji temu.";
            } else {
                $del_stmt = mysqli_prepare($conn, "DELETE FROM services WHERE service_id = ?");
                mysqli_stmt_bind_param($del_stmt, "i", $delete_id);
                if (mysqli_stmt_execute($del_stmt)) {
                    mysqli_stmt_close($del_stmt);
                    header("Location: services.php?msg=deleted");
                    exit();
                } else {
                    mysqli_stmt_close($del_stmt);
                    $error = "Gagal memadam perkhidmatan.";
                }
            }
        }
    }
}

$services_res = mysqli_query($conn, "SELECT service_id, service_name, description, price, duration FROM services ORDER BY service_id ASC");

$page_title = "Senarai Perkhidmatan - BookMyShine";
$active_nav = "services";
$base_path = "../";
require_once '../includes/header.php';
?>

<h1 class="page-heading">Senarai Perkhidmatan</h1>

<?php if ($notice !== ''): ?>
    <div class="msg-box msg-success"><strong>Berjaya:</strong> <?php echo htmlspecialchars($notice); ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="msg-box msg-error"><strong>Ralat:</strong> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="table-top-actions" style="justify-content: center;">
    <a href="#borang-perkhidmatan" class="btn btn-outline btn-small">Tambah Perkhidmatan</a>
</div>

<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>Bil</th>
                <th>Kod</th>
                <th>Nama</th>
                <th>Tempoh</th>
                <th>Harga</th>
                <th class="no-print">Tindakan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($services_res && mysqli_num_rows($services_res) > 0): ?>
                <?php $bil = 1; ?>
                <?php while ($srv = mysqli_fetch_assoc($services_res)): ?>
                    <tr>
                        <td><?php echo $bil++; ?>.</td>
                        <td><strong>S<?php echo str_pad((string)(int)$srv['service_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($srv['service_name']); ?></strong><br>
                            <small style="color: var(--text-secondary);"><?php echo htmlspecialchars($srv['description']); ?></small>
                        </td>
                        <td><?php echo (int)$srv['duration']; ?> minit</td>
                        <td>RM <?php echo number_format((float)$srv['price'], 2); ?></td>
                        <td class="no-print">
                            <div class="action-icons">
                                <a href="services.php?edit=<?php echo (int)$srv['service_id']; ?>#borang-perkhidmatan" class="icon-btn" title="Kemaskini Perkhidmatan" aria-label="Kemaskini Perkhidmatan">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                    </svg>
                                </a>
                                <form method="POST" action="services.php" class="inline-form" onsubmit="return confirm('Adakah anda pasti mahu memadam perkhidmatan ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="service_id" value="<?php echo (int)$srv['service_id']; ?>">
                                    <button type="submit" class="icon-btn icon-btn-danger" title="Padam Perkhidmatan" aria-label="Padam Perkhidmatan">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                            <path d="M10 11v6"/>
                                            <path d="M14 11v6"/>
                                            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Tiada perkhidmatan didaftarkan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-bottom-actions" style="margin-bottom: 34px;">
    <button type="button" class="btn btn-outline btn-small" onclick="window.print();">Cetak</button>
</div>

<div class="form-card no-print" id="borang-perkhidmatan">
    <h2 class="form-card-title">
        <?php echo $edit_service ? "Borang Kemaskini Perkhidmatan" : "Borang Tambah Perkhidmatan"; ?>
    </h2>
    <form method="POST" action="services.php<?php echo $edit_service ? '?edit=' . (int)$edit_service['service_id'] : ''; ?>">
        <?php if ($edit_service): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="service_id" value="<?php echo (int)$edit_service['service_id']; ?>">

            <div class="form-row">
                <label for="service_code">Kod Perkhidmatan :</label>
                <input type="text" id="service_code" value="S<?php echo str_pad((string)(int)$edit_service['service_id'], 2, '0', STR_PAD_LEFT); ?>" readonly>
            </div>
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>

        <div class="form-row">
            <label for="service_name">Nama Perkhidmatan :</label>
            <input type="text" id="service_name" name="service_name" value="<?php echo htmlspecialchars((string)$service_name); ?>" required>
        </div>

        <div class="form-row form-row-top">
            <label for="description">Penerangan :</label>
            <textarea id="description" name="description" rows="3" required><?php echo htmlspecialchars((string)$description); ?></textarea>
        </div>

        <div class="form-row">
            <label for="price">Harga (RM) :</label>
            <input type="number" step="0.01" min="0.01" id="price" name="price" value="<?php echo htmlspecialchars((string)$price); ?>" required>
        </div>

        <div class="form-row">
            <label for="duration">Tempoh (Minit) :</label>
            <input type="number" min="1" id="duration" name="duration" value="<?php echo htmlspecialchars((string)$duration); ?>" required>
        </div>

        <div class="form-actions-center">
            <button type="submit"><?php echo $edit_service ? "KEMASKINI" : "SIMPAN"; ?></button>
            <?php if ($edit_service): ?>
                <a href="services.php" class="btn btn-outline">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
