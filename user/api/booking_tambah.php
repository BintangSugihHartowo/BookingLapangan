<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../koneksi.php';

function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['error' => $pesan], JSON_UNESCAPED_UNICODE);
    exit;
}
function menit($jam) {
    [$h, $m] = explode(':', $jam);
    return ((int)$h) * 60 + ((int)$m);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gagal(405, 'Gunakan metode POST');
}

$in       = json_decode(file_get_contents('php://input'), true) ?? [];
$nama     = trim($in['nama'] ?? '');
$telp     = trim($in['no_telp'] ?? '');
$idProduk = (int)($in['id_produk'] ?? 0);
$tanggal  = $in['tanggal_main'] ?? '';
$mulai    = $in['jam_mulai'] ?? '';
$selesai  = $in['jam_selesai'] ?? '';

if ($nama === '' || mb_strlen($nama) > 50) {
    gagal(422, 'Nama pelanggan wajib diisi (maksimal 50 karakter)');
}
if (!preg_match('/^\+?[0-9]{8,20}$/', $telp)) {
    gagal(422, 'No telepon harus berupa angka (8-20 digit)');
}
if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $t) || !checkdate((int)$t[2], (int)$t[3], (int)$t[1])) {
    gagal(422, 'Tanggal main harus berformat YYYY-MM-DD');
}
if (!preg_match('/^\d{2}:\d{2}$/', $mulai) || !preg_match('/^\d{2}:\d{2}$/', $selesai)) {
    gagal(422, 'Jam harus berformat HH:MM');
}

$durasi = menit($selesai) - menit($mulai);
if ($durasi <= 0 || $durasi % 60 !== 0) {
    gagal(422, 'Durasi harus kelipatan 1 jam dan jam selesai setelah jam mulai');
}

$stmt = $koneksi->prepare('SELECT id_produk, waktu, harga FROM produk WHERE id_produk = ?');
$stmt->bind_param('i', $idProduk);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_assoc();
if (!$sesi) {
    gagal(422, 'Sesi tidak ditemukan');
}

if (preg_match('/(\d{2})[.:](\d{2})\s*-\s*(\d{2})[.:](\d{2})/', $sesi['waktu'], $m)) {
    $jamBuka  = $m[1] . ':' . $m[2];
    $jamTutup = $m[3] . ':' . $m[4];
} else {
    $jamBuka  = ((int)$sesi['id_produk'] === 1) ? '08:00' : '15:00';
    $jamTutup = ((int)$sesi['id_produk'] === 1) ? '15:00' : '22:00';
}

if (menit($mulai) < menit($jamBuka) || menit($selesai) > menit($jamTutup)) {
    gagal(422, 'Jam di luar sesi ' . $sesi['waktu']);
}

$mulaiSql   = $mulai . ':00';
$selesaiSql = $selesai . ':00';

try {
    $koneksi->begin_transaction();

    $cek = $koneksi->prepare(
        'SELECT COUNT(*) FROM booking
         WHERE tngl_main = ? AND jam_mulai < ? AND jam_selesai > ? FOR UPDATE'
    );
    $cek->bind_param('sss', $tanggal, $selesaiSql, $mulaiSql);
    $cek->execute();
    if ($cek->get_result()->fetch_row()[0] > 0) {
        $koneksi->rollback();
        gagal(409, 'Jam tersebut sudah dibooking');
    }

    $hariIni = date('Y-m-d');
    $ins = $koneksi->prepare(
        'INSERT INTO booking (tngl_main, jam_mulai, jam_selesai, nama, tgl_booking, no_telp, id_produk)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->bind_param('ssssssi', $tanggal, $mulaiSql, $selesaiSql, $nama, $hariIni, $telp, $idProduk);
    $ins->execute();
    $id = $koneksi->insert_id;

    $koneksi->commit();
} catch (Throwable $e) {
    $koneksi->rollback();
    gagal(500, 'Gagal menyimpan booking');
}

$jam = intdiv($durasi, 60);
http_response_code(201);
echo json_encode([
    'id_booking'    => $id,
    'kode'          => 'GF - ' . str_pad($id, 4, '0', STR_PAD_LEFT),
    'sesi'          => $sesi['waktu'],
    'jumlah_jam'    => $jam,
    'harga_per_jam' => $sesi['harga'],
    'total'         => $jam * $sesi['harga'],
], JSON_UNESCAPED_UNICODE);