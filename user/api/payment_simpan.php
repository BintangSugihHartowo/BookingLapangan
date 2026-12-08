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

function resolveEnumValue($colMeta, $preferred, $fallbacks) {
    $type = $colMeta['Type'] ?? '';
    if (stripos($type, 'enum(') !== 0) {
        return $preferred;
    }
    preg_match_all("/'([^']+)'/", $type, $m);
    $allowed = $m[1] ?? [];
    if (in_array($preferred, $allowed, true)) return $preferred;
    foreach ($fallbacks as $fb) {
        if (in_array($fb, $allowed, true)) return $fb;
    }
    return $allowed[0] ?? $preferred;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $id_booking   = isset($input['id_booking']) ? (int)$input['id_booking'] : 0;
    $jenis_bayar  = trim($input['jenis_bayar'] ?? 'DP');
    $jumlah_bayar = isset($input['jumlah_bayar']) ? (float)$input['jumlah_bayar'] : 0;

    if ($id_booking <= 0 || $jumlah_bayar <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Data pembayaran tidak valid.']);
        exit;
    }

    if (!in_array($jenis_bayar, ['DP', 'Lunas'], true)) {
        $jenis_bayar = 'DP';
    }

    $pCols   = getTableCols($conn, 'payment');
    $pStatus = pickCol($pCols, ['status_bayar', 'status', 'status_pembayaran'], 'status');
    $pJumlah = pickCol($pCols, ['jumlah_bayar', 'jumlah', 'nominal', 'total_bayar'], 'jumlah_bayar');
    $pJenis  = pickCol($pCols, ['jenis_bayar', 'jenis', 'metode_bayar', 'metode', 'tipe_bayar'], null);
    $pDate   = pickCol($pCols, ['tngl_bayar', 'tgl_bayar', 'tanggal_bayar'], null);

    $statusVal = resolveEnumValue($pCols[$pStatus] ?? [], 'Pending', ['Menunggu', 'Menunggu Verifikasi', 'Belum Lunas']);
    $statusEsc = mysqli_real_escape_string($conn, $statusVal);

    // Hapus pengajuan Pending lama milik booking yang sama agar tidak ganda
    mysqli_query($conn, "DELETE FROM payment WHERE id_booking = $id_booking AND `$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi','$statusEsc')");

    $fields = ['id_booking', "`$pJumlah`", "`$pStatus`"];
    $values = [$id_booking, $jumlah_bayar, "'$statusEsc'"];

    if ($pJenis) {
        $jenisVal = resolveEnumValue($pCols[$pJenis] ?? [], $jenis_bayar, ['Transfer', 'DP', 'Lunas']);
        $fields[] = "`$pJenis`";
        $values[] = "'" . mysqli_real_escape_string($conn, $jenisVal) . "'";
    }
    if ($pDate) {
        $fields[] = "`$pDate`";
        $values[] = "CURDATE()";
    }

    $sql = "INSERT INTO payment (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
    mysqli_query($conn, $sql);

    echo json_encode([
        'success'      => true,
        'id_booking'   => $id_booking,
        'status_bayar' => $statusVal,
        'message'      => 'Konfirmasi pembayaran dikirim dan menunggu verifikasi admin.'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'API payment_simpan: ' . $e->getMessage()]);
}