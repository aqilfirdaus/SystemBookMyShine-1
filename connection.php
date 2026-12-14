<?php
// Tetapkan zon waktu Malaysia supaya semakan tarikh dan masa adalah tepat
date_default_timezone_set('Asia/Kuala_Lumpur');

// Maklumat sambungan pangkalan data MySQL (tetapan lalai Laragon)
$host = "localhost";
$username = "root";
$password = "";
$database = "bookmyshine";

// Bina sambungan ke MySQL menggunakan mysqli
$conn = mysqli_connect($host, $username, $password, $database);

// Semak jika sambungan gagal
if (!$conn) {
    die("Sambungan ke pangkalan data gagal: " . mysqli_connect_error());
}

// Tetapkan aksara UTF-8
mysqli_set_charset($conn, "utf8mb4");
?>
