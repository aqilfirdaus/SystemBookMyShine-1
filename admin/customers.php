<?php
session_start();
require_once '../connection.php';

// Kawalan akses: hanya pentadbir dibenarkan melihat senarai maklumat pelanggan
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$sql = "SELECT u.user_id, u.name, u.email, u.phone, COUNT(a.appointment_id) AS jumlah_tempahan
        FROM users u
        LEFT JOIN appointments a ON u.user_id = a.user_id
        WHERE u.role = 'pelanggan'
        GROUP BY u.user_id, u.name, u.email, u.phone
        ORDER BY u.user_id DESC";
$result = mysqli_query($conn, $sql);

$page_title = "Maklumat Pelanggan - BookMyShine";
$active_nav = "customers";
$base_path = "../";
require_once '../includes/header.php';
?>

<h1 class="page-heading">Senarai Pelanggan Berdaftar</h1>

<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>Bil</th>
                <th>ID Pelanggan</th>
                <th>Nama Penuh</th>
                <th>E-mel</th>
                <th>Nombor Telefon</th>
                <th>Jumlah Tempahan</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php $bil = 1; ?>
                <?php while ($cust = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $bil++; ?>.</td>
                        <td><strong>#<?php echo (int)$cust['user_id']; ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($cust['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($cust['email']); ?></td>
                        <td><?php echo htmlspecialchars($cust['phone']); ?></td>
                        <td><?php echo (int)$cust['jumlah_tempahan']; ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Tiada pelanggan berdaftar buat masa ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-bottom-actions">
    <button type="button" class="btn btn-outline btn-small" onclick="window.print();">Cetak</button>
</div>

<?php require_once '../includes/footer.php'; ?>
