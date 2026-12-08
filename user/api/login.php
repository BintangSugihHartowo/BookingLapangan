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
$username = trim($in['username'] ?? '');
$password = $in['password'] ?? '';

if (preg_match('/^[0-9+\s-]+$/', $username)) {
    $username = preg_replace('/\D/', '', $username);
    if (strpos($username, '0') === 0) {
        $username = '62' . substr($username, 1);
    } elseif (strpos($username, '62') !== 0) {
        $username = '62' . $username;
    }
}

$stmt = $koneksi->prepare('SELECT id_user, nama, password_hash, role FROM pengguna WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password_hash'])) {
    gagal(401, 'Username atau password salah');
}

session_regenerate_id(true);
$_SESSION['id_user'] = $user['id_user'];
$_SESSION['nama']    = $user['nama'];
$_SESSION['role']    = $user['role'];

echo json_encode(['nama' => $user['nama'], 'role' => $user['role']], JSON_UNESCAPED_UNICODE);
