<?php
session_start();
require_once 'connection.php';

// Pastikan hanya pelanggan yang log masuk boleh membatalkan janji temu sendiri
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if ($_SESSION['role'] !== 'pelanggan') {
    header("Location: admin/dashboard.php");
    exit();
}

// Terima permintaan POST sahaja bagi mengelakkan pembatalan secara tidak sengaja
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: appointments.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$appointment_id = (int)($_POST['appointment_id'] ?? 0);

if ($appointment_id <= 0) {
    header("Location: appointments.php?msg=cancel_error");
    exit();
}

// Semak pemilikan dan status semasa janji temu
$check_stmt = mysqli_prepare($conn, "SELECT status FROM appointments WHERE appointment_id = ? AND user_id = ? LIMIT 1");
mysqli_stmt_bind_param($check_stmt, "ii", $appointment_id, $user_id);
mysqli_stmt_execute($check_stmt);
$res = mysqli_stmt_get_result($check_stmt);
$appointment = mysqli_fetch_assoc($res);
mysqli_stmt_close($check_stmt);

if (!$appointment) {
    header("Location: appointments.php?msg=not_allowed");
    exit();
}

// Hanya status Pending dan Approved dibenarkan untuk dibatalkan oleh pelanggan
if ($appointment['status'] !== 'Pending' && $appointment['status'] !== 'Approved') {
    header("Location: appointments.php?msg=not_allowed");
    exit();
}

$upd_stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND user_id = ?");
mysqli_stmt_bind_param($upd_stmt, "ii", $appointment_id, $user_id);

if (mysqli_stmt_execute($upd_stmt)) {
    mysqli_stmt_close($upd_stmt);
    header("Location: appointments.php?msg=cancelled");
    exit();
} else {
    mysqli_stmt_close($upd_stmt);
    header("Location: appointments.php?msg=cancel_error");
    exit();
}
?>
