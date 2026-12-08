<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../koneksi.php';
require __DIR__ . '/../auth.php';

function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['error' => $pesan], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gagal(405, 'Gunakan metode POST');
}

$in       = json_decode(file_get_contents('php://input'), true) ?? [];
$nama     = trim($in['nama'] ?? '');
$telp     = preg_replace('/\D/', '', $in['telepon'] ?? '');
$password = $in['password'] ?? '';

if (strpos($telp, '0') === 0) {
    $telp = '62' . substr($telp, 1);
} elseif (strpos($telp, '62') !== 0) {
    $telp = '62' . $telp;
}

if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
    gagal(422, 'Nama harus 2-50 karakter');
}
if (!preg_match('/^628\d{8,12}$/', $telp)) {
    gagal(422, 'Nomor telepon tidak valid');
}
if (strlen($password) < 6) {
    gagal(422, 'Password minimal 6 karakter');
}

$cek = $koneksi->prepare('SELECT id_user FROM pengguna WHERE username = ?');
$cek->bind_param('s', $telp);
$cek->execute();
if ($cek->get_result()->fetch_assoc()) {
    gagal(409, 'Nomor telepon sudah terdaftar');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'pelanggan';
$ins  = $koneksi->prepare('INSERT INTO pengguna (nama, username, password_hash, role) VALUES (?, ?, ?, ?)');
$ins->bind_param('ssss', $nama, $telp, $hash, $role);
$ins->execute();

session_regenerate_id(true);
$_SESSION['id_user'] = $koneksi->insert_id;
$_SESSION['nama']    = $nama;
$_SESSION['role']    = $role;

http_response_code(201);
echo json_encode(['nama' => $nama, 'role' => $role], JSON_UNESCAPED_UNICODE);
