<?php
// Copy this file to koneksi.php and use your own database user and password
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$user = 'garuda';
$pass = 'garuda123';
$db   = 'Booking_lap(2)';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi = mysqli_init();
$koneksi->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);
$koneksi->real_connect($host, $user, $pass, $db);
$koneksi->set_charset('utf8mb4');
