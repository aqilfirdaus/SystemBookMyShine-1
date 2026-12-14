<?php
session_start();
require_once 'connection.php';

// Ambil senarai perkhidmatan pembersihan kereta untuk dipaparkan di halaman utama
$services_result = mysqli_query($conn, "SELECT service_id, service_name, description, price, duration FROM services ORDER BY service_id ASC");

$page_title = "BookMyShine - Sistem Janji Temu Pembersihan Kereta";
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
    <?php if (!isset($_SESSION['user_id'])): ?>
    <div class="hero-actions">
        <a href="login.php" class="btn btn-primary">BUAT JANJI TEMU</a>
        <a href="register.php" class="btn btn-outline">Daftar Akaun Baharu</a>
    </div>
    <?php elseif ($_SESSION['role'] === 'admin'): ?>
    <div class="hero-actions">
        <a href="admin/dashboard.php" class="btn btn-primary">PANEL PENTADBIR</a>
    </div>
    <?php endif; ?>
</section>

<h2 class="section-title" id="perkhidmatan">Senarai Perkhidmatan Pembersihan Kereta</h2>
<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>Bil</th>
                <th>Kod</th>
                <th>Nama Perkhidmatan</th>
                <th>Penerangan</th>
                <th>Harga (RM)</th>
                <th>Tempoh</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($services_result && mysqli_num_rows($services_result) > 0): ?>
                <?php $bil = 1; ?>
                <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                    <tr>
                        <td><?php echo $bil++; ?></td>
                        <td><strong>S<?php echo str_pad((string)(int)$service['service_id'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($service['service_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($service['description']); ?></td>
                        <td>RM <?php echo number_format((float)$service['price'], 2); ?></td>
                        <td><?php echo (int)$service['duration']; ?> minit</td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Tiada perkhidmatan didaftarkan buat masa ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>
