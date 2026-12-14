<?php
session_start();

// Kosongkan semua pemboleh ubah sesi
$_SESSION = array();

// Tamatkan sesi
session_destroy();

// Halakan pengguna kembali ke halaman log masuk
header("Location: login.php");
exit();
?>
