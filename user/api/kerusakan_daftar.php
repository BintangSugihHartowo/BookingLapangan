<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../koneksi.php';

$sql = "SELECT k.id_laporan, k.barang, k.deskripsi, k.tngl_laporan,
               b.id_booking, b.nama, b.tngl_main, b.jam_mulai, b.jam_selesai
        FROM kerusakan k
        JOIN booking b ON b.id_booking = k.id_booking
        ORDER BY k.tngl_laporan DESC, k.id_laporan DESC
        LIMIT 200";
$baris = $koneksi->query($sql)->fetch_all(MYSQLI_ASSOC);

$hasil = [];
foreach ($baris as $r) {
    $hasil[] = [
        'id_laporan'      => $r['id_laporan'],
        'barang'          => $r['barang'],
        'deskripsi'       => $r['deskripsi'],
        'tanggal_laporan' => $r['tngl_laporan'],
        'booking'         => [
            'id_booking'   => $r['id_booking'],
            'kode'         => 'GF - ' . str_pad($r['id_booking'], 4, '0', STR_PAD_LEFT),
            'nama'         => $r['nama'],
            'tanggal_main' => $r['tngl_main'],
            'jam_mulai'    => substr($r['jam_mulai'], 0, 5),
            'jam_selesai'  => substr($r['jam_selesai'], 0, 5),
        ],
    ];
}

echo json_encode(['jumlah' => count($hasil), 'data' => $hasil], JSON_UNESCAPED_UNICODE);
