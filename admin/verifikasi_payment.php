<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_admin = !empty($_SESSION['is_admin']) || !empty($_SESSION['garuda_admin']) || !empty($_SESSION['login']) || !empty($_SESSION['admin']) || !empty($_SESSION['username']);
if (!$is_admin) {
    header("Location: login.php?redirect=verifikasi_payment.php");
    exit;
}

require_once 'config/koneksi.php';

function getTableColsAdmin($conn, $table) {
    $cols = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table`");
    while ($r = mysqli_fetch_assoc($res)) {
        $cols[$r['Field']] = $r;
    }
    return $cols;
}

function pickColAdmin($cols, $candidates, $default = null) {
    foreach ($candidates as $c) {
        if (isset($cols[$c])) return $c;
    }
    return $default;
}

function resolveEnumAdmin($colMeta, $preferred, $fallbacks) {
    $type = $colMeta['Type'] ?? '';
    if (stripos($type, 'enum(') !== 0) return $preferred;
    preg_match_all("/'([^']+)'/", $type, $m);
    $allowed = $m[1] ?? [];
    if (in_array($preferred, $allowed, true)) return $preferred;
    foreach ($fallbacks as $fb) {
        if (in_array($fb, $allowed, true)) return $fb;
    }
    return $allowed[0] ?? $preferred;
}

$bCols  = getTableColsAdmin($conn, 'booking');
$prCols = getTableColsAdmin($conn, 'produk');
$pCols  = getTableColsAdmin($conn, 'payment');

$bTglMain = pickColAdmin($bCols, ['tngl_main', 'tgl_main', 'tanggal_main'], 'tngl_main');
$bNama    = pickColAdmin($bCols, ['nama', 'nama_pemesan', 'nama_pelanggan'], 'nama');
$bTelp    = pickColAdmin($bCols, ['no_telp', 'no_hp', 'telepon'], 'no_telp');

$prWaktu  = pickColAdmin($prCols, ['waktu', 'sesi', 'nama_produk', 'nama'], 'waktu');
$prHarga  = pickColAdmin($prCols, ['harga', 'tarif', 'harga_per_jam'], 'harga');

$pStatus  = pickColAdmin($pCols, ['status_bayar', 'status', 'status_pembayaran'], 'status_bayar');
$pJumlah  = pickColAdmin($pCols, ['jumlah_bayar', 'jumlah', 'nominal', 'total_bayar'], 'jumlah_bayar');
$pJenis   = pickColAdmin($pCols, ['jenis_bayar', 'jenis', 'metode_bayar', 'metode', 'tipe_bayar'], null);
$pDate    = pickColAdmin($pCols, ['tngl_bayar', 'tgl_bayar', 'tanggal_bayar'], null);

$valLunas   = resolveEnumAdmin($pCols[$pStatus] ?? [], 'Lunas', ['Terverifikasi', 'Verified', 'Paid']);
$valPending = resolveEnumAdmin($pCols[$pStatus] ?? [], 'Pending', ['Menunggu', 'Menunggu Verifikasi']);
$valDitolak = resolveEnumAdmin($pCols[$pStatus] ?? [], 'Ditolak', ['Belum Lunas', 'Unpaid']);

$pesan_sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'], $_POST['id_booking'])) {
    $id_booking = (int)$_POST['id_booking'];
    $aksi       = $_POST['aksi'];

    $q_tagihan = mysqli_query($conn, "SELECT ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.`$prHarga`) AS total_sewa
                                      FROM booking b JOIN produk pr ON pr.id_produk = b.id_produk
                                      WHERE b.id_booking = $id_booking LIMIT 1");
    $total_sewa = $q_tagihan ? (float)(mysqli_fetch_assoc($q_tagihan)['total_sewa'] ?? 0) : 0;

    
if ($aksi === 'konfirmasi') {

    // Periksa pembayaran yang masih menunggu verifikasi
    $cek_pending = mysqli_query($conn, "
        SELECT COUNT(*) AS jml
        FROM payment
        WHERE id_booking = $id_booking
        AND `$pStatus` IN (
            'Pending',
            'Menunggu',
            'Menunggu Verifikasi',
            '$valPending'
        )
    ");

    $jml_pending = $cek_pending
        ? (int)mysqli_fetch_assoc($cek_pending)['jml']
        : 0;

    if ($jml_pending > 0) {

        // TAHAP 1: Konfirmasi pembayaran DP atau pelunasan
        $update = mysqli_query($conn, "
            UPDATE payment
            SET `$pStatus` = '$valLunas'
            WHERE id_booking = $id_booking
            AND `$pStatus` IN (
                'Pending',
                'Menunggu',
                'Menunggu Verifikasi',
                '$valPending'
            )
        ");

        if ($update) {
            $pesan_sukses = "Pembayaran GF - "
                . str_pad($id_booking, 4, '0', STR_PAD_LEFT)
                . " berhasil diverifikasi!";
        } else {
            $pesan_sukses = "Gagal memverifikasi pembayaran.";
        }

    } else {

        // TAHAP 2: Konfirmasi sisa pembayaran secara manual

        $cek_lunas = mysqli_query($conn, "
            SELECT COALESCE(SUM(`$pJumlah`), 0) AS terbayar
            FROM payment
            WHERE id_booking = $id_booking
            AND `$pStatus` IN (
                'Lunas',
                'Terverifikasi',
                'Verified',
                'Paid',
                '$valLunas'
            )
        ");

        $sudah_bayar = $cek_lunas
            ? (float)mysqli_fetch_assoc($cek_lunas)['terbayar']
            : 0;

        $sisa = max(0, $total_sewa - $sudah_bayar);

        if ($sisa > 0) {

            $fields = ['id_booking', "`$pJumlah`", "`$pStatus`"];
            $values = [$id_booking, $sisa, "'$valLunas'"];

            if ($pJenis) {
                $jenisVal = resolveEnumAdmin(
                    $pCols[$pJenis] ?? [],
                    'Lunas',
                    ['Transfer', 'DP']
                );

                $jenisEsc = mysqli_real_escape_string($conn, $jenisVal);

                $fields[] = "`$pJenis`";
                $values[] = "'$jenisEsc'";
            }

            if ($pDate) {
                $fields[] = "`$pDate`";
                $values[] = "CURDATE()";
            }

            $insert = mysqli_query($conn, "
                INSERT INTO payment (" . implode(', ', $fields) . ")
                VALUES (" . implode(', ', $values) . ")
            ");

            if ($insert) {
                $pesan_sukses = "Booking GF - "
                    . str_pad($id_booking, 4, '0', STR_PAD_LEFT)
                    . " berhasil dilunasi!";
            } else {
                $pesan_sukses = "Gagal mencatat pelunasan: "
                    . mysqli_error($conn);
            }

        } else {

            $pesan_sukses = "Booking sudah lunas.";

        }
    }

} elseif ($aksi === 'tolak') {

    // Tolak hanya transaksi yang masih pending
    $tolak = mysqli_query($conn, "
        UPDATE payment
        SET `$pStatus` = '$valDitolak'
        WHERE id_booking = $id_booking
        AND `$pStatus` IN (
            'Pending',
            'Menunggu',
            'Menunggu Verifikasi',
            '$valPending'
        )
    ");

    if ($tolak && mysqli_affected_rows($conn) > 0) {
        $pesan_sukses = "Pembayaran GF - "
            . str_pad($id_booking, 4, '0', STR_PAD_LEFT)
            . " berhasil ditolak.";
    } else {
        $pesan_sukses = "Tidak ada pembayaran pending yang dapat ditolak.";
    }


    } elseif ($aksi === 'tolak') {
        $cek_pending = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM payment WHERE id_booking = $id_booking AND `$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi','$valPending')");
        $jml_pending = $cek_pending ? (int)mysqli_fetch_assoc($cek_pending)['jml'] : 0;

        if ($jml_pending > 0) {
            mysqli_query($conn, "UPDATE payment SET `$pStatus` = '$valDitolak' WHERE id_booking = $id_booking AND `$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi','$valPending')");
        } else {
            mysqli_query($conn, "UPDATE payment SET `$pStatus` = '$valDitolak' WHERE id_booking = $id_booking");
        }
        $pesan_sukses = "Pembayaran GF - " . str_pad($id_booking, 4, '0', STR_PAD_LEFT) . " ditolak. User otomatis dikembalikan ke halaman pembayaran.";
    }
}

$jenisSub = $pJenis
    ? "COALESCE((SELECT p2.`$pJenis` FROM payment p2 WHERE p2.id_booking = b.id_booking AND p2.`$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi','$valPending') LIMIT 1), 'Transfer')"
    : "'Transfer'";

    // Menghitung total DP, baik yang masih pending maupun sudah terverifikasi
$dpSub = $pJenis
    ? "COALESCE((
        SELECT SUM(p2.`$pJumlah`)
        FROM payment p2
        WHERE p2.id_booking = b.id_booking
        AND UPPER(TRIM(p2.`$pJenis`)) = 'DP'
        AND p2.`$pStatus` IN (
            'Pending',
            'Menunggu',
            'Menunggu Verifikasi',
            '$valPending',
            'Lunas',
            'Terverifikasi',
            'Verified',
            'Paid',
            '$valLunas'
        )
    ), 0)"
    : "0";

$sql = "SELECT b.id_booking,
               b.`$bNama` AS nama,
               b.`$bTelp` AS no_telp,
               b.`$bTglMain` AS tngl_main,
               b.jam_mulai,
               b.jam_selesai,
               pr.`$prWaktu` AS sesi,
               pr.`$prHarga` AS harga,
               ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.`$prHarga`) AS total_sewa,
               COALESCE((SELECT SUM(p.`$pJumlah`) FROM payment p WHERE p.id_booking = b.id_booking AND p.`$pStatus` IN ('Lunas','Terverifikasi','Verified','Paid','$valLunas')), 0) AS terbayar,
               COALESCE((SELECT SUM(p.`$pJumlah`) FROM payment p WHERE p.id_booking = b.id_booking AND p.`$pStatus` IN ('Pending','Menunggu','Menunggu Verifikasi','$valPending')), 0) AS pending_bayar,
               $jenisSub AS pending_jenis,
                $dpSub AS total_dp
        FROM booking b
        JOIN produk pr ON pr.id_produk = b.id_produk
        HAVING pending_bayar > 0
            OR (terbayar > 0 AND terbayar < total_sewa)
        ORDER BY (pending_bayar > 0) DESC, b.id_booking DESC";

$res = mysqli_query($conn, $sql);
$daftar = [];

while ($row = mysqli_fetch_assoc($res)) {

    $row['sisa_tagihan_dp'] = max(
        0,
        (float)$row['total_sewa'] - (float)$row['total_dp']
    );

    $daftar[] = $row;
}

$bulan_id = [
    '01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
    '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'
];

require_once 'includes/header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold tracking-tight">Verifikasi Pembayaran</h2>
    <p class="text-sm mt-1">Klik <strong>Konfirmasi</strong> jika mutasi transfer sudah masuk.</p>
</div>

<?php if ($pesan_sukses !== ''): ?>
    <div class="bg-emerald-500/20 border border-emerald-500/40 text-emerald-950 font-medium text-sm px-5 py-3.5 rounded-2xl mb-5 shadow-sm">
        <?= htmlspecialchars($pesan_sukses) ?>
    </div>
<?php endif; ?>

<div class="bg-[#102542] text-white rounded-3xl shadow-xl overflow-hidden">
    <?php if (empty($daftar)): ?>
        <div class="p-10 text-center text-slate-300 text-sm">
            Tidak ada pembayaran yang menunggu verifikasi.
        </div>
    <?php else: ?>
        <div class="divide-y divide-white/15">
            <?php foreach ($daftar as $row): ?>
                <?php
                $kode = 'GF - ' . str_pad($row['id_booking'], 4, '0', STR_PAD_LEFT);
                $tgl_parts = explode('-', $row['tngl_main']);
                $tgl_tampil = count($tgl_parts) === 3 ? $tgl_parts[2] . ' ' . ($bulan_id[$tgl_parts[1]] ?? $tgl_parts[1]) . ' ' . $tgl_parts[0] : $row['tngl_main'];
                $total    = (float)$row['total_sewa'];
                $terbayar = (float)$row['terbayar'];
                $pending  = (float)$row['pending_bayar'];
                $jenisPending = strtoupper(trim($row['pending_jenis'] ?? ''));
                $totalDp = (float)($row['total_dp'] ?? 0);

                $sisaTagihanDp = max(0, $total - $totalDp);

                $isDp = $totalDp > 0 || $jenisPending === 'DP';
                ?>
                <div class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-white/5 transition">
                    <div class="space-y-1 min-w-[260px]">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold bg-sky-500/20 text-sky-300 border border-sky-400/30 px-2.5 py-0.5 rounded-full"><?= $kode ?></span>
                            <span class="font-bold text-base"><?= htmlspecialchars($row['nama']) ?></span>
                            <span class="text-xs text-slate-400">(<?= htmlspecialchars($row['no_telp']) ?>)</span>
                        </div>
                        <div class="text-xs text-slate-300">
                            <?= $tgl_tampil ?> • <?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?>
                        </div>
                        <div class="text-sm font-semibold text-emerald-400">
                            Tagihan: Rp<?= number_format($total, 0, ',', '.') ?>

                            <?php if ($isDp): ?>
                            
                                <div class="text-amber-300 mt-1">
                                    Transfer DP: Rp<?= number_format($totalDp, 0, ',', '.') ?>
                                </div>
                            
                                <div class="text-sky-300 mt-1">
                                    Sisa Tagihan: Rp<?= number_format($sisaTagihanDp, 0, ',', '.') ?>
                                </div>
                            
                            <?php elseif ($pending > 0): ?>
                            
                                <span class="text-amber-300 ml-2">
                                    • Transfer <?= htmlspecialchars($row['pending_jenis']) ?>:
                                    Rp<?= number_format($pending, 0, ',', '.') ?>
                                </span>
                            
                            <?php endif; ?>
                        </div>
                    </div>

                    
                    <form method="POST" class="flex items-center gap-2.5 shrink-0">
                        <input type="hidden" name="id_booking" value="<?= (int)$row['id_booking'] ?>">
                        <button type="submit" name="aksi" value="konfirmasi"
                                class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs px-5 py-2.5 rounded-full shadow transition">

                            <?php if ($pending > 0 && strtoupper(trim($row['pending_jenis'])) === 'DP'): ?>
                                Konfirmasi DP
                            <?php else: ?>
                                Lunas
                            <?php endif; ?>
                            
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>