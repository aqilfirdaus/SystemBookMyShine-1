<?php
session_start();
require_once 'connection.php';

// Pastikan hanya pelanggan yang log masuk boleh membuat tempahan
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] !== 'pelanggan') {
    header("Location: admin/dashboard.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Slot masa operasi yang dibenarkan (format 24 jam untuk MySQL TIME)
$time_slots = [
    '09:00:00' => '09:00 Pagi',
    '10:00:00' => '10:00 Pagi',
    '11:00:00' => '11:00 Pagi',
    '12:00:00' => '12:00 Tengah Hari',
    '14:00:00' => '02:00 Petang',
    '15:00:00' => '03:00 Petang',
    '16:00:00' => '04:00 Petang',
    '17:00:00' => '05:00 Petang'
];

// Ambil maklumat pelanggan daripada pangkalan data
$user_stmt = mysqli_prepare($conn, "SELECT name, email, phone FROM users WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_res = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_res);
mysqli_stmt_close($user_stmt);

$customer_name = $user['name'] ?? '';
$customer_email = $user['email'] ?? '';
$customer_phone = $user['phone'] ?? '';

$service_id = '';
$appointment_date = date('Y-m-d');
$appointment_time = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = $_POST['booking_token'] ?? '';
    $session_token = $_SESSION['booking_token'] ?? '';
    $is_valid_token = ($session_token !== '' && $submitted_token !== '' && hash_equals($session_token, $submitted_token));

    // Gunakan token sekali guna supaya klik berganda atau muat semula tidak menghantar tempahan dua kali
    unset($_SESSION['booking_token']);

    $service_id = (int)($_POST['service_id'] ?? 0);
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');

    $today = date('Y-m-d');
    $parsed_date = DateTime::createFromFormat('Y-m-d', $appointment_date);
    $is_valid_date = $parsed_date && $parsed_date->format('Y-m-d') === $appointment_date;

    if (!$is_valid_token) {
        $error = "Sesi borang telah tamat atau tempahan telah dihantar. Sila semak senarai janji temu anda sebelum mencuba lagi.";
    } elseif ($service_id <= 0 || $appointment_date === '' || $appointment_time === '' || $customer_name === '' || $customer_phone === '') {
        $error = "Sila lengkapkan semua maklumat tempahan.";
    } elseif (!$is_valid_date) {
        $error = "Format tarikh tidak sah.";
    } elseif ($appointment_date < $today) {
        $error = "Tarikh janji temu tidak boleh pada masa yang telah lepas.";
    } elseif (!array_key_exists($appointment_time, $time_slots)) {
        $error = "Sila pilih slot masa yang sah.";
    } elseif ($appointment_date === $today && strtotime($appointment_date . ' ' . $appointment_time) <= time()) {
        $error = "Slot masa yang dipilih pada hari ini telah berlalu. Sila pilih masa lain.";
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $customer_phone)) {
        $error = "Nombor telefon tidak sah.";
    } else {
        // Sahkan perkhidmatan wujud dalam jadual services
        $srv_check = mysqli_prepare($conn, "SELECT service_id FROM services WHERE service_id = ? LIMIT 1");
        mysqli_stmt_bind_param($srv_check, "i", $service_id);
        mysqli_stmt_execute($srv_check);
        mysqli_stmt_store_result($srv_check);
        $service_exists = mysqli_stmt_num_rows($srv_check) > 0;
        mysqli_stmt_close($srv_check);

        if (!$service_exists) {
            $error = "Perkhidmatan yang dipilih tidak dijumpai.";
        } else {
            // Elakkan tempahan berganda pada tarikh dan masa yang sama bagi perkhidmatan yang sama
            $dup_stmt = mysqli_prepare(
                $conn,
                "SELECT appointment_id FROM appointments
                 WHERE service_id = ? AND appointment_date = ? AND appointment_time = ?
                 AND status NOT IN ('Rejected', 'Cancelled')
                 LIMIT 1"
            );
            mysqli_stmt_bind_param($dup_stmt, "iss", $service_id, $appointment_date, $appointment_time);
            mysqli_stmt_execute($dup_stmt);
            mysqli_stmt_store_result($dup_stmt);

            if (mysqli_stmt_num_rows($dup_stmt) > 0) {
                mysqli_stmt_close($dup_stmt);
                $error = "Maaf, slot masa ini telah ditempah bagi perkhidmatan tersebut. Sila pilih tarikh atau masa lain.";
            } else {
                mysqli_stmt_close($dup_stmt);

                // Elakkan pelanggan yang sama menempah dua perkhidmatan pada tarikh dan masa yang sama
                $user_dup_stmt = mysqli_prepare(
                    $conn,
                    "SELECT appointment_id FROM appointments
                     WHERE user_id = ? AND appointment_date = ? AND appointment_time = ?
                     AND status NOT IN ('Rejected', 'Cancelled')
                     LIMIT 1"
                );
                mysqli_stmt_bind_param($user_dup_stmt, "iss", $user_id, $appointment_date, $appointment_time);
                mysqli_stmt_execute($user_dup_stmt);
                mysqli_stmt_store_result($user_dup_stmt);

                if (mysqli_stmt_num_rows($user_dup_stmt) > 0) {
                    mysqli_stmt_close($user_dup_stmt);
                    $error = "Anda sudah mempunyai janji temu aktif pada tarikh dan masa ini. Sila pilih tarikh atau masa lain.";
                } else {
                    mysqli_stmt_close($user_dup_stmt);

                    // Kemas kini maklumat pelanggan jika ada perubahan pada nama atau nombor telefon
                    $upd_user = mysqli_prepare($conn, "UPDATE users SET name = ?, phone = ? WHERE user_id = ?");
                    mysqli_stmt_bind_param($upd_user, "ssi", $customer_name, $customer_phone, $user_id);
                    mysqli_stmt_execute($upd_user);
                    mysqli_stmt_close($upd_user);
                    $_SESSION['name'] = $customer_name;

                    // Simpan tempahan janji temu baharu dengan status lalai 'Pending'
                    $status = 'Pending';
                    $ins_stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, status)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($ins_stmt, "iisss", $user_id, $service_id, $appointment_date, $appointment_time, $status);

                    if (mysqli_stmt_execute($ins_stmt)) {
                        mysqli_stmt_close($ins_stmt);
                        header("Location: appointments.php?msg=booked");
                        exit();
                    } else {
                        mysqli_stmt_close($ins_stmt);
                        $error = "Tempahan gagal disimpan. Sila cuba semula.";
                    }
                }
            }
        }
    }
}

// Jana token baharu untuk paparan borang ini
$_SESSION['booking_token'] = bin2hex(random_bytes(16));

// Ambil senarai perkhidmatan untuk pilihan
$services_res = mysqli_query($conn, "SELECT service_id, service_name, price, duration FROM services ORDER BY service_id ASC");

$page_title = "Borang Janji Temu - BookMyShine";
$active_nav = "booking";
$base_path = "";
require_once 'includes/header.php';
?>

<?php if ($error !== ''): ?>
    <div class="msg-box msg-error"><strong>Ralat:</strong> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="form-card">
    <h1 class="form-card-title">Borang Janji Temu</h1>

    <form method="POST" action="booking.php" id="booking-form">
        <input type="hidden" name="booking_token" value="<?php echo htmlspecialchars($_SESSION['booking_token']); ?>">

        <div class="form-row">
            <label for="appointment_date">Tarikh :</label>
            <input type="date" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($appointment_date); ?>" required>
        </div>

        <div class="form-row">
            <label for="appointment_time">Masa :</label>
            <select id="appointment_time" name="appointment_time" required>
                <option value="">-- Pilih Masa --</option>
                <?php foreach ($time_slots as $time_value => $time_label): ?>
                    <option value="<?php echo htmlspecialchars($time_value); ?>" <?php echo ($appointment_time === $time_value) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($time_label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row form-row-top">
            <label>Perkhidmatan :</label>
            <div class="service-radio-list">
                <?php if ($services_res): ?>
                    <?php while ($srv = mysqli_fetch_assoc($services_res)): ?>
                        <label class="service-radio-item">
                            <span class="service-radio-left">
                                <input
                                    type="radio"
                                    name="service_id"
                                    value="<?php echo (int)$srv['service_id']; ?>"
                                    <?php echo ((int)$service_id === (int)$srv['service_id']) ? 'checked' : ''; ?>
                                    required>
                                <span><?php echo htmlspecialchars($srv['service_name']); ?></span>
                            </span>
                            <span class="service-radio-meta">
                                RM <?php echo number_format((float)$srv['price'], 2); ?> &middot; <?php echo (int)$srv['duration']; ?>m
                            </span>
                        </label>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <label for="customer_name">Nama Penuh :</label>
            <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($customer_name); ?>" required>
        </div>

        <div class="form-row">
            <label for="customer_phone">No. Telefon :</label>
            <input type="text" id="customer_phone" name="customer_phone" value="<?php echo htmlspecialchars($customer_phone); ?>" required>
        </div>

        <div class="form-row">
            <label for="customer_email">E-mel :</label>
            <input type="email" id="customer_email" value="<?php echo htmlspecialchars($customer_email); ?>" readonly>
        </div>

        <div class="form-actions-center">
            <button type="submit" id="submit-booking-btn">HANTAR</button>
        </div>
    </form>
</div>

<script>
(function () {
    var form = document.getElementById('booking-form');
    var btn = document.getElementById('submit-booking-btn');
    if (!form) return;

    // Elakkan penghantaran secara tidak sengaja apabila menekan Enter pada input atau dropdown
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
            e.preventDefault();
        }
    });

    // Halang klik berganda semasa borang sedang dihantar
    form.addEventListener('submit', function () {
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'MENGHANTAR...';
        }
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
