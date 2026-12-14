<?php
session_start();
require_once '../connection.php';

// Kawalan akses: hanya pentadbir dibenarkan masuk
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

// Kira statistik ringkas sistem
$total_services = 0;
$res_srv = mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM services");
if ($res_srv && $row = mysqli_fetch_assoc($res_srv)) {
    $total_services = (int)$row['jumlah'];
}

$total_customers = 0;
$res_cust = mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'pelanggan'");
if ($res_cust && $row = mysqli_fetch_assoc($res_cust)) {
    $total_customers = (int)$row['jumlah'];
}

$appt_stats = [
    'total' => 0,
    'Pending' => 0,
    'Approved' => 0,
    'Rejected' => 0,
    'Completed' => 0,
    'Cancelled' => 0
];
$res_appt = mysqli_query($conn, "SELECT status, COUNT(*) AS jumlah FROM appointments GROUP BY status");
if ($res_appt) {
    while ($row = mysqli_fetch_assoc($res_appt)) {
        $appt_stats['total'] += (int)$row['jumlah'];
        if (isset($appt_stats[$row['status']])) {
            $appt_stats[$row['status']] = (int)$row['jumlah'];
        }
    }
}

// Ambil 5 janji temu terkini untuk paparan ringkas
$recent_res = mysqli_query(
    $conn,
    "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status,
            u.name AS customer_name, u.phone AS customer_phone,
            s.service_name, s.price
     FROM appointments a
     INNER JOIN users u ON a.user_id = u.user_id
     INNER JOIN services s ON a.service_id = s.service_id
     ORDER BY a.appointment_id DESC
     LIMIT 5"
);

$page_title = "Papan Pemuka Pentadbir - BookMyShine";
$active_nav = "home";
$base_path = "../";
$load_lottie = true;
require_once '../includes/header.php';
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
        Log masuk sebagai <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>. Urus senarai perkhidmatan, janji temu pelanggan, dan maklumat tempahan daripada satu papan pemuka.
    </p>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Perkhidmatan</div>
        <div class="stat-value"><?php echo $total_services; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pelanggan</div>
        <div class="stat-value"><?php echo $total_customers; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Semua Janji Temu</div>
        <div class="stat-value"><?php echo $appt_stats['total']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending</div>
        <div class="stat-value"><?php echo $appt_stats['Pending']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Approved</div>
        <div class="stat-value"><?php echo $appt_stats['Approved']; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Completed</div>
        <div class="stat-value"><?php echo $appt_stats['Completed']; ?></div>
    </div>
</div>

<h2 class="section-title">Janji Temu Terkini</h2>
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
            </tr>
        </thead>
        <tbody>
            <?php if ($recent_res && mysqli_num_rows($recent_res) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($recent_res)): ?>
                    <tr>
                        <td><strong>BMS<?php echo str_pad((string)(int)$row['appointment_id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                        <td>
                            <?php echo date('Y-m-d', strtotime($row['appointment_date'])); ?><br>
                            <small><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($row['service_name']); ?></td>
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
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Tiada rekod janji temu buat masa ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-bottom-actions">
    <a href="appointments.php" class="btn btn-primary">Urus Semua Janji Temu</a>
    <a href="services.php" class="btn btn-outline">Urus Perkhidmatan</a>
    <a href="customers.php" class="btn btn-outline">Lihat Pelanggan</a>
</div>

<?php require_once '../includes/footer.php'; ?>
