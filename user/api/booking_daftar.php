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
    $bCols  = getTableCols($conn, 'booking');
    $prCols = getTableCols($conn, 'produk');
    $pCols  = getTableCols($conn, 'payment');

    $bTglMain = pickCol($bCols, ['tngl_main', 'tgl_main', 'tanggal_main'], 'tngl_main');
    $bTglBook = pickCol($bCols, ['tngl_booking', 'tgl_booking', 'tanggal_booking'], $bTglMain);
    $bNama    = pickCol($bCols, ['nama', 'nama_pemesan', 'nama_pelanggan'], 'nama');
    $bTelp    = pickCol($bCols, ['no_telp', 'no_hp', 'telepon'], 'no_telp');

    $prWaktu  = pickCol($prCols, ['waktu', 'sesi', 'nama_produk', 'nama'], 'waktu');
    $prHarga  = pickCol($prCols, ['harga', 'tarif', 'harga_per_jam'], 'harga');

    $pStatus  = pickCol($pCols, ['status_bayar', 'status', 'status_pembayaran'], 'status');
    $pJumlah  = pickCol($pCols, ['jumlah_bayar', 'jumlah', 'nominal', 'total_bayar'], 'jumlah_bayar');
    $pJenis   = pickCol($pCols, ['jenis_bayar', 'jenis', 'metode_bayar', 'metode', 'tipe_bayar'], null);

    $q       = trim($_GET['q'] ?? '');
    $tanggal = trim($_GET['tanggal'] ?? '');
    $sesi    = trim($_GET['sesi'] ?? '');
    $status  = trim($_GET['status'] ?? '');

    $jenisSub = $pJenis
        ? "COALESCE((SELECT p2.`$pJenis` FROM payment p2 WHERE p2.id_booking = b.id_booking AND p2.`$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi') LIMIT 1), '')"
        : "''";

    $sql = "SELECT b.id_booking,
                   b.`$bNama` AS nama,
                   b.`$bTelp` AS no_telp,
                   b.`$bTglMain` AS tngl_main,
                   b.jam_mulai,
                   b.jam_selesai,
                   b.`$bTglBook` AS tgl_booking,
                   pr.`$prWaktu` AS sesi,
                   pr.`$prHarga` AS harga,
                   ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600, 2) AS jumlah_jam,
                   ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.`$prHarga`) AS total_tagihan,
                   COALESCE((SELECT SUM(p.`$pJumlah`) FROM payment p WHERE p.id_booking = b.id_booking AND p.`$pStatus` IN ('Lunas','Terverifikasi','Verified','Paid')), 0) AS terbayar,
                   COALESCE((SELECT SUM(p.`$pJumlah`) FROM payment p WHERE p.id_booking = b.id_booking AND p.`$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi')), 0) AS pending_bayar,
                   $jenisSub AS pending_jenis
            FROM booking b
            JOIN produk pr ON pr.id_produk = b.id_produk
            WHERE 1=1";

    if ($q !== '') {
        $q_esc = mysqli_real_escape_string($conn, $q);
        $num_q = (int)preg_replace('/\D/', '', $q);
        $sql .= " AND (b.`$bNama` LIKE '%$q_esc%' OR b.`$bTelp` LIKE '%$q_esc%' OR CONCAT('GF - ', LPAD(b.id_booking, 4, '0')) LIKE '%$q_esc%'";
        if ($num_q > 0) $sql .= " OR b.id_booking = $num_q";
        $sql .= ")";
    }
    if ($tanggal !== '') {
        $t_esc = mysqli_real_escape_string($conn, $tanggal);
        $sql .= " AND b.`$bTglMain` = '$t_esc'";
    }
    if ($sesi !== '') {
        $s_esc = mysqli_real_escape_string($conn, $sesi);
        $sql .= " AND pr.`$prWaktu` LIKE '%$s_esc%'";
    }

    $sql .= " ORDER BY b.id_booking DESC";
    $res = mysqli_query($conn, $sql);

    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $total    = (float)$row['total_tagihan'];
        $terbayar = (float)$row['terbayar'];
        $pending  = (float)$row['pending_bayar'];
        $sisa     = max(0, $total - $terbayar);

        if ($terbayar >= $total && $total > 0) {
            $st = 'Lunas';
        } elseif ($pending > 0) {
            $st = 'Pending';
        } elseif ($terbayar > 0) {
            $st = 'DP';
        } else {
            $st = 'Belum Lunas';
        }

        if ($status !== '' && strcasecmp($st, $status) !== 0) {
            continue;
        }

        $data[] = [
            'id_booking'    => (int)$row['id_booking'],
            'kode'          => 'GF - ' . str_pad($row['id_booking'], 4, '0', STR_PAD_LEFT),
            'nama'          => $row['nama'],
            'no_telp'       => $row['no_telp'],
            'tanggal_main'  => $row['tngl_main'],
            'jam_mulai'     => substr($row['jam_mulai'], 0, 5),
            'jam_selesai'   => substr($row['jam_selesai'], 0, 5),
            'jumlah_jam'    => (float)$row['jumlah_jam'],
            'sesi'          => $row['sesi'],
            'tgl_booking'   => $row['tgl_booking'],
            'total'         => $total,
            'terbayar'      => $terbayar,
            'pending_bayar' => $pending,
            'pending_jenis' => $row['pending_jenis'],
            'sisa'          => $sisa,
            'status_bayar'  => $st
        ];
    }

    echo json_encode(['data' => $data]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'API booking_daftar: ' . $e->getMessage()]);
}