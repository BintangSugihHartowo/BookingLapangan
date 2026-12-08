<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../koneksi.php';

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    http_response_code(400);
    echo json_encode(['error' => 'Format tanggal harus YYYY-MM-DD']);
    exit;
}

function menit($jam) {
    [$h, $m] = explode(':', $jam);
    return ((int)$h) * 60 + ((int)$m);
}
function teksJam($menit) {
    return sprintf('%02d.%02d', intdiv($menit, 60), $menit % 60);
}
function statusBayar($b) {
    if ($b['terbayar'] >= $b['total'] && $b['total'] > 0) {
        return 'Lunas';
    }
    return $b['terbayar'] > 0 ? 'DP' : 'Belum Lunas';
}

// Disesuaikan dengan kolom status_bayar pada tabel payment di booking_lap2
$sql = "SELECT b.id_booking, b.nama, b.no_telp, b.jam_mulai, b.jam_selesai,
               ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.harga) AS total,
               COALESCE((SELECT SUM(p.jumlah_bayar) FROM payment p
                         WHERE p.id_booking = b.id_booking AND p.status_bayar = 'Lunas'), 0) AS terbayar
        FROM booking b
        JOIN produk pr ON pr.id_produk = b.id_produk
        WHERE b.tngl_main = ?
        ORDER BY b.jam_mulai";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param('s', $tanggal);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ambil data dari tabel produk (id_produk, waktu, harga) lalu sesuaikan formatnya untuk app.js
$raw_produk = $koneksi->query('SELECT id_produk, waktu, harga FROM produk ORDER BY id_produk ASC')->fetch_all(MYSQLI_ASSOC);
$sesi = [];
foreach ($raw_produk as $idx => $pr) {
    if (preg_match('/(\d{2})[.:](\d{2})\s*-\s*(\d{2})[.:](\d{2})/', $pr['waktu'], $m)) {
        $jam_buka  = $m[1] . ':' . $m[2] . ':00';
        $jam_tutup = $m[3] . ':' . $m[4] . ':00';
    } else {
        $jam_buka  = ($idx === 0) ? '08:00:00' : '15:00:00';
        $jam_tutup = ($idx === 0) ? '15:00:00' : '22:00:00';
    }

    $sesi[] = [
        'id_produk' => (int)$pr['id_produk'],
        'nama_sesi' => $pr['waktu'],
        'jam_buka'  => $jam_buka,
        'jam_tutup' => $jam_tutup,
        'harga'     => (float)$pr['harga'],
    ];
}

$slot = [];
$kosong = 0;
foreach ($sesi as $s) {
    for ($t = menit($s['jam_buka']); $t < menit($s['jam_tutup']); $t += 60) {
        $item = [
            'jam'    => teksJam($t) . ' - ' . teksJam($t + 60),
            'sesi'   => $s['nama_sesi'],
            'terisi' => false,
        ];
        foreach ($bookings as $b) {
            if (menit($b['jam_mulai']) < $t + 60 && menit($b['jam_selesai']) > $t) {
                $item['terisi']       = true;
                $item['kode']         = 'GF - ' . str_pad($b['id_booking'], 4, '0', STR_PAD_LEFT);
                $item['nama']         = $b['nama'];
                $item['no_telp']      = $b['no_telp'];
                $item['status_bayar'] = statusBayar($b);
                break;
            }
        }
        if (!$item['terisi']) {
            $kosong++;
        }
        $slot[] = $item;
    }
}

$dp = 0;
foreach ($bookings as $b) {
    if (statusBayar($b) === 'DP') {
        $dp++;
    }
}

$q = $koneksi->prepare('SELECT COUNT(*) FROM kerusakan WHERE tngl_laporan = ?');
$q->bind_param('s', $tanggal);
$q->execute();
$laporan = $q->get_result()->fetch_row()[0];

echo json_encode([
    'tanggal'   => $tanggal,
    'statistik' => [
        'booking_hari_ini' => count($bookings),
        'slot_kosong'      => $kosong,
        'dp_berjalan'      => $dp,
        'laporan_baru'     => $laporan,
    ],
    'sesi' => $sesi,
    'slot' => $slot,
], JSON_UNESCAPED_UNICODE);