<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../koneksi.php';

function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['error' => $pesan], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gagal(405, 'Gunakan metode POST');
}

$in        = json_decode(file_get_contents('php://input'), true) ?? [];
$barang    = trim($in['barang'] ?? '');
$deskripsi = trim($in['deskripsi'] ?? '');
$idBooking = (int)($in['id_booking'] ?? 0);
$tanggal   = $in['tanggal_laporan'] ?? date('Y-m-d');

if ($barang === '' || mb_strlen($barang) > 50) {
    gagal(422, 'Nama barang wajib diisi (maksimal 50 karakter)');
}
if ($deskripsi === '' || mb_strlen($deskripsi) > 100) {
    gagal(422, 'Deskripsi wajib diisi (maksimal 100 karakter)');
}
if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $t) || !checkdate($t[2], $t[3], $t[1])) {
    gagal(422, 'Tanggal laporan harus berformat YYYY-MM-DD');
}

$cek = $koneksi->prepare('SELECT id_booking FROM booking WHERE id_booking = ?');
$cek->bind_param('i', $idBooking);
$cek->execute();
if (!$cek->get_result()->fetch_assoc()) {
    gagal(422, 'Booking terkait tidak ditemukan');
}

$ins = $koneksi->prepare(
    'INSERT INTO kerusakan (barang, deskripsi, tngl_laporan, id_booking) VALUES (?, ?, ?, ?)'
);
$ins->bind_param('sssi', $barang, $deskripsi, $tanggal, $idBooking);
$ins->execute();

http_response_code(201);
echo json_encode(['id_laporan' => $koneksi->insert_id], JSON_UNESCAPED_UNICODE);
