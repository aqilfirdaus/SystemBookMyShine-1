<?php
session_start();
require_once 'connection.php';

// Jika pengguna sudah log masuk, halakan ke papan pemuka masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$error = "";
$success = "";
$name = "";
$phone = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Pengesahan input asas
    if ($name === '' || $phone === '' || $email === '' || $password === '' || $confirm_password === '') {
        $error = "Sila lengkapkan semua ruangan yang diperlukan.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format alamat e-mel tidak sah.";
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
        $error = "Nombor telefon tidak sah. Gunakan 8 hingga 20 aksara nombor.";
    } elseif (strlen($password) < 6) {
        $error = "Kata laluan mestilah sekurang-kurangnya 6 aksara.";
    } elseif ($password !== $confirm_password) {
        $error = "Kata laluan dan pengesahan kata laluan tidak sepadan.";
    } else {
        // Semak sama ada e-mel telah didaftarkan
        $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "E-mel ini telah didaftarkan. Sila gunakan e-mel lain atau log masuk.";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            // Simpan kata laluan menggunakan hash yang selamat
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'pelanggan';

            $insert_stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "sssss", $name, $email, $phone, $hashed_password, $role);

            if (mysqli_stmt_execute($insert_stmt)) {
                $success = "Pendaftaran berjaya! Anda kini boleh log masuk ke sistem.";
                $name = "";
                $phone = "";
                $email = "";
            } else {
                $error = "Pendaftaran gagal. Sila cuba semula.";
            }
            mysqli_stmt_close($insert_stmt);
        }
    }
}

$page_title = "Daftar Pelanggan - BookMyShine";
$active_nav = "register";
$base_path = "";
require_once 'includes/header.php';
?>

<h1 class="page-heading">Pendaftaran Pelanggan</h1>
<p class="page-subheading">Cipta akaun anda untuk mula membuat janji temu cucian kereta.</p>

<?php if ($error !== ''): ?>
    <div class="msg-box msg-error"><strong>Ralat:</strong> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="msg-box msg-success">
        <strong>Berjaya:</strong> <?php echo htmlspecialchars($success); ?>
        <a href="login.php" style="font-weight: 700; color: inherit; margin-left: 6px;">Log Masuk Sekarang</a>
    </div>
<?php endif; ?>

<div class="form-card">
    <h2 class="form-card-title">Borang Daftar Akaun</h2>
    <form method="POST" action="register.php">
        <div class="form-row">
            <label for="name">Nama Penuh :</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
        </div>

        <div class="form-row">
            <label for="phone">No. Telefon :</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>" placeholder="Contoh: 0123456789" required>
        </div>

        <div class="form-row">
            <label for="email">E-mel :</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>

        <div class="form-row">
            <label for="password">Kata Laluan :</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-row">
            <label for="confirm_password">Sahkan Kata Laluan :</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-actions-center">
            <button type="submit">DAFTAR AKAUN</button>
        </div>
    </form>

    <p style="text-align:center; margin: 18px 0 0; color: var(--text-secondary);">
        Sudah mempunyai akaun? <a href="login.php" style="color: var(--accent); font-weight: 600;">Log masuk di sini</a>.
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
