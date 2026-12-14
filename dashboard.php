<?php
session_start();
require_once 'connection.php';

// Pastikan hanya pelanggan yang telah log masuk boleh mengakses halaman ini
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] !== 'pelanggan') {
    header("Location: admin/dashboard.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Ambil maklumat terkini pelanggan
$user_stmt = mysqli_prepare($conn, "SELECT name, email, phone FROM users WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_res = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_res);
mysqli_stmt_close($user_stmt);

// Ambil ringkasan bilangan janji temu pelanggan
$stats = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'completed' => 0
];
$stat_stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) AS jumlah FROM appointments WHERE user_id = ? GROUP BY status");
mysqli_stmt_bind_param($stat_stmt, "i", $user_id);
mysqli_stmt_execute($stat_stmt);
$stat_res = mysqli_stmt_get_result($stat_stmt);
while ($row = mysqli_fetch_assoc($stat_res)) {
    $stats['total'] += (int)$row['jumlah'];
    if ($row['status'] === 'Pending') {
        $stats['pending'] = (int)$row['jumlah'];
    } elseif ($row['status'] === 'Approved') {
        $stats['approved'] = (int)$row['jumlah'];
    } elseif ($row['status'] === 'Completed') {
        $stats['completed'] = (int)$row['jumlah'];
    }
}
mysqli_stmt_close($stat_stmt);

// Ambil senarai perkhidmatan untuk rujukan pelanggan
$services_res = mysqli_query($conn, "SELECT service_id, service_name, description, price, duration FROM services ORDER BY service_id ASC");

$page_title = "Papan Pemuka Pelanggan - BookMyShine";
$active_nav = "home";
$base_path = "";
$load_lottie = true;
require_once 'includes/header.php';
?>

<section class="hero-stage">
    <div class="lottie-medallion" aria-label="Animasi Servis Pembersihan Kereta">
        <dotlottie-player
            src="https://assets-v2.lottiefiles.com/a/9215ae56-117a-11ee-b827-a33efaa3721a/xKhh69srRv.lottie"
            background="transparent"
            speed="1"
            loop
            autoplay>
        </dotlottie-player>
    </div>

    <h1 class="hero-title">Selamat Datang ke Sistem Janji Temu</h1>
    <p class="hero-desc">
        Hai <strong><?php echo htmlspecialchars($user['name'] ?? $_SESSION['name']); ?></strong>, pilih pakej cucian kereta anda dan buat tempahan slot masa dengan mudah.
    </p>
</section>

<div class="info-card">
    <div>
        <strong>Maklumat Akaun Pelanggan</strong><br>
        <span><?php echo htmlspecialchars($user['name'] ?? ''); ?> &middot; <?php echo htmlspecialchars($user['email'] ?? ''); ?> &middot; <?php echo htmlspecialchars($user['phone'] ?? ''); ?></span>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Jumlah Tempahan</div>
        <div class="stat-value"><?php echo $stats['total']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menunggu Pengesahan</div>
        <div class="stat-value"><?php echo $stats['pending']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Diluluskan</div>
        <div class="stat-value"><?php echo $stats['approved']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Selesai</div>
        <div class="stat-value"><?php echo $stats['completed']; ?></div>
    </div>
</div>

<h2 class="section-title">Senarai Servis Pembersihan Kereta</h2>
<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>Kod</th>
                <th>Nama Perkhidmatan</th>
                <th>Penerangan</th>
                <th>Harga (RM)</th>
                <th>Tempoh</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($services_res && mysqli_num_rows($services_res) > 0): ?>
                <?php while ($srv = mysqli_fetch_assoc($services_res)): ?>
                    <tr>
                        <td><strong>S<?php echo str_pad((string)(int)$srv['service_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($srv['service_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($srv['description']); ?></td>
                        <td>RM <?php echo number_format((float)$srv['price'], 2); ?></td>
                        <td><?php echo (int)$srv['duration']; ?> minit</td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">Tiada perkhidmatan tersedia.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
