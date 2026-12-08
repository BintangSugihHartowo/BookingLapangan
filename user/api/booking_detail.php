<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../koneksi.php';

function getTableCols($conn, $table) {
    $cols = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table`");
    while ($r = mysqli_fetch_assoc($res)) {
        $cols[$r['Field']] = $r;
    }
    return $cols;
}

function pickCol($cols, $candidates, $default = null) {
    foreach ($candidates as $c) {
        if (isset($cols[$c])) return $c;
    }
    return $default;
}

try {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID booking tidak valid']);
        exit;
    }

    $bCols  = getTableCols($conn, 'booking');
    $prCols = getTableCols($conn, 'produk');
    $pCols  = getTableCols($conn, 'payment');

    $bTglMain = pickCol($bCols, ['tngl_main', 'tgl_main', 'tanggal_main'], 'tngl_main');
    $bNama    = pickCol($bCols, ['nama', 'nama_pemesan', 'nama_pelanggan'], 'nama');
    $bTelp    = pickCol($bCols, ['no_telp', 'no_hp', 'telepon'], 'no_telp');

    $prWaktu  = pickCol($prCols, ['waktu', 'sesi', 'nama_produk', 'nama'], 'waktu');
    $prHarga  = pickCol($prCols, ['harga', 'tarif', 'harga_per_jam'], 'harga');

    $pStatus  = pickCol($pCols, ['status_bayar', 'status', 'status_pembayaran'], 'status_bayar');
    $pJumlah  = pickCol($pCols, ['jumlah_bayar', 'jumlah', 'nominal', 'total_bayar'], 'jumlah_bayar');
    $pJenis   = pickCol($pCols, ['jenis_bayar', 'jenis', 'metode_bayar', 'metode', 'tipe_bayar'], null);

    $sql = "SELECT b.id_booking,
                   b.`$bNama` AS nama,
                   b.`$bTelp` AS no_telp,
                   b.`$bTglMain` AS tngl_main,
                   b.jam_mulai,
                   b.jam_selesai,
                   pr.`$prWaktu` AS sesi,
                   pr.`$prHarga` AS harga,
                   ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600, 2) AS jumlah_jam,
                   ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.`$prHarga`) AS total_tagihan
            FROM booking b
            JOIN produk pr ON pr.id_produk = b.id_produk
            WHERE b.id_booking = $id LIMIT 1";

    $res = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($res);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Data booking tidak ditemukan']);
        exit;
    }

    $pembayaran = [];
    $terbayar = 0;
    $pending  = 0;
    $ditolak  = 0;

    $q_pay = mysqli_query($conn, "SELECT * FROM payment WHERE id_booking = $id");
    while ($p = mysqli_fetch_assoc($q_pay)) {
        $amt = (float)($p[$pJumlah] ?? 0);
        $st  = (string)($p[$pStatus] ?? 'Pending');
        if (in_array($st, ['Lunas', 'Terverifikasi', 'Verified', 'Paid'], true)) {
            $terbayar += $amt;
        } elseif (in_array($st, ['Pending', 'Menunggu', 'Menunggu Verifikasi'], true)) {
            $pending += $amt;
        } elseif (in_array($st, ['Ditolak', 'Belum Lunas', 'Unpaid'], true)) {
            $ditolak += $amt;
        }

        $pembayaran[] = [
            'jenis_bayar'  => $pJenis && isset($p[$pJenis]) ? $p[$pJenis] : 'Transfer',
            'jumlah_bayar' => $amt,
            'status'       => $st
        ];
    }

    $total = (float)$row['total_tagihan'];
    $sisa  = max(0, $total - $terbayar);

    if ($terbayar >= $total && $total > 0) {
        $status_bayar = 'Lunas';
    } elseif ($pending > 0) {
        $status_bayar = 'Pending';
    } elseif ($terbayar > 0) {
        $status_bayar = 'DP';
    } elseif ($ditolak > 0) {
        $status_bayar = 'Ditolak';
    } else {
        $status_bayar = 'Belum Lunas';
    }

    echo json_encode([
        'id_booking'    => (int)$row['id_booking'],
        'no_booking'    => str_pad($row['id_booking'], 4, '0', STR_PAD_LEFT),
        'kode'          => 'GF - ' . str_pad($row['id_booking'], 4, '0', STR_PAD_LEFT),
        'nama'          => $row['nama'],
        'no_telp'       => $row['no_telp'],
        'tanggal_main'  => $row['tngl_main'],
        'jam_mulai'     => substr($row['jam_mulai'], 0, 5),
        'jam_selesai'   => substr($row['jam_selesai'], 0, 5),
        'jumlah_jam'    => (float)$row['jumlah_jam'],
        'sesi'          => $row['sesi'],
        'harga_per_jam' => (float)$row['harga'],
        'total'         => $total,
        'terbayar'      => $terbayar,
        'pending_bayar' => $pending,
        'sisa'          => $sisa,
        'status_bayar'  => $status_bayar,
        'pembayaran'    => $pembayaran
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'API booking_detail: ' . $e->getMessage()]);
}