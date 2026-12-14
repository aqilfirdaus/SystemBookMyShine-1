<?php
session_start();
require_once 'connection.php';

// Jika pengguna sudah log masuk, halakan terus ke papan pemuka mengikut peranan
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$error = "";
$identifier = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = "Sila masukkan e-mel atau nama pengguna dan kata laluan.";
    } else {
        // Cari pengguna berdasarkan e-mel atau nama penuh
        $stmt = mysqli_prepare($conn, "SELECT user_id, name, email, password, role FROM users WHERE email = ? OR name = ?");
        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $authenticated_user = null;
        while ($row = mysqli_fetch_assoc($result)) {
            $stored_hash = $row['password'];

            // Semak kata laluan menggunakan password_verify (format standard PHP)
            if (password_verify($password, $stored_hash)) {
                $authenticated_user = $row;
                break;
            }

            // Sokongan naik taraf automatik untuk kata laluan contoh SHA-256 daripada database.sql
            if (strlen($stored_hash) === 64 && hash_equals($stored_hash, hash('sha256', $password))) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $upd_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($upd_stmt, "si", $new_hash, $row['user_id']);
                mysqli_stmt_execute($upd_stmt);
                mysqli_stmt_close($upd_stmt);

                $authenticated_user = $row;
                break;
            }
        }
        mysqli_stmt_close($stmt);

        if ($authenticated_user !== null) {
            // Jana semula ID sesi untuk keselamatan
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$authenticated_user['user_id'];
            $_SESSION['name'] = $authenticated_user['name'];
            $_SESSION['email'] = $authenticated_user['email'];
            $_SESSION['role'] = $authenticated_user['role'];

            if ($authenticated_user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "E-mel/nama pengguna atau kata laluan tidak tepat.";
        }
    }
}

$page_title = "Log Masuk - BookMyShine";
$active_nav = "login";
$base_path = "";
require_once 'includes/header.php';
?>

<h1 class="page-heading">Log Masuk Sistem</h1>
<p class="page-subheading">Akses akaun Pelanggan atau Pentadbir BookMyShine anda.</p>

<?php if ($error !== ''): ?>
    <div class="msg-box msg-error"><strong>Ralat:</strong> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="form-card">
    <h2 class="form-card-title">Maklumat Akaun</h2>
    <form method="POST" action="login.php">
        <div class="form-row">
            <label for="identifier">E-mel / Nama :</label>
            <input type="text" id="identifier" name="identifier" value="<?php echo htmlspecialchars($identifier); ?>" required>
        </div>

        <div class="form-row">
            <label for="password">Kata Laluan :</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-actions-center">
            <button type="submit">LOG MASUK</button>
        </div>
    </form>

    <p style="text-align:center; margin: 18px 0 0; color: var(--text-secondary);">
        Belum mempunyai akaun pelanggan? <a href="register.php" style="color: var(--accent); font-weight: 600;">Daftar di sini</a>.
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
