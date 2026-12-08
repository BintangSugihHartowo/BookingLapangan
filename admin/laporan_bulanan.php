<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_admin = !empty($_SESSION['is_admin']) || !empty($_SESSION['garuda_admin']) || !empty($_SESSION['login']) || !empty($_SESSION['admin']) || !empty($_SESSION['username']);
if (!$is_admin) {
    header("Location: login.php?redirect=laporan_bulanan.php");
    exit;
}

require_once 'config/koneksi.php';

$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');

if ($bulan < 1 || $bulan > 12) $bulan = (int)date('m');
if ($tahun < 2020 || $tahun > 2035) $tahun = (int)date('Y');

$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Query rekap transaksi booking & pembayaran pada bulan/tahun terpilih
$sql = "SELECT b.id_booking, b.tngl_main, b.jam_mulai, b.jam_selesai, b.nama, b.no_telp,
               pr.waktu AS sesi, pr.harga,
               ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600, 1) AS durasi_jam,
               ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * pr.harga) AS total_sewa,
               COALESCE((SELECT SUM(p.jumlah_bayar) FROM payment p WHERE p.id_booking = b.id_booking AND p.status_bayar = 'Lunas'), 0) AS terbayar,
               COALESCE((SELECT SUM(p.jumlah_bayar) FROM payment p WHERE p.id_booking = b.id_booking AND p.status_bayar = 'Pending'), 0) AS pending_bayar
        FROM booking b
        JOIN produk pr ON pr.id_produk = b.id_produk
        WHERE MONTH(b.tngl_main) = ? AND YEAR(b.tngl_main) = ?
        ORDER BY b.tngl_main ASC, b.jam_mulai ASC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $bulan, $tahun);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$transaksi = [];
$total_pemasukan = 0;
$total_pending   = 0;
$total_jam       = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $transaksi[] = $row;
    $total_pemasukan += (float)$row['terbayar'];
    $total_pending   += (float)$row['pending_bayar'];
    $total_jam       += (float)$row['durasi_jam'];
}
$total_booking = count($transaksi);

// Hitung jumlah laporan kerusakan pada bulan & tahun terpilih
$q_rusak = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM kerusakan WHERE MONTH(tngl_laporan) = ? AND YEAR(tngl_laporan) = ?");
mysqli_stmt_bind_param($q_rusak, 'ii', $bulan, $tahun);
mysqli_stmt_execute($q_rusak);
$total_kerusakan = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($q_rusak))['jml'];

require_once 'includes/header.php';
?>

<style>
@media print {
    header, .no-print { display: none !important; }
    body { background: #fff !important; }
    main { max-width: 100% !important; padding: 0 !important; }
}
</style>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold tracking-tight">Laporan Bulanan</h2>
        <p class="text-sm mt-1">Rekap pendapatan dan operasional lapangan — Periode <?= $nama_bulan[$bulan] . ' ' . $tahun ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-2 no-print">
        <form method="GET" class="flex items-center gap-2 bg-white/60 backdrop-blur-md border border-white/60 p-1.5 rounded-full shadow-sm">
            <select name="bulan" class="bg-transparent text-xs font-semibold text-slate-900 px-3 py-1.5 rounded-full focus:outline-none">
                <?php foreach ($nama_bulan as $num => $label): ?>
                    <option value="<?= $num ?>" <?= $num === $bulan ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun" class="bg-transparent text-xs font-semibold text-slate-900 px-3 py-1.5 rounded-full focus:outline-none">
                <?php for ($y = 2025; $y <= 2027; $y++): ?>
                    <option value="<?= $y ?>" <?= $y === $tahun ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="bg-[#102542] hover:bg-[#1b3a66] text-white text-xs font-semibold px-4 py-1.5 rounded-full transition">
                Tampilkan
            </button>
        </form>

        <button onclick="window.print()" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow-sm transition">
            Cetak Laporan
        </button>
    </div>
</div>

<!-- Kartu Ringkasan Bulanan -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-[#102542] text-white rounded-2xl p-5 shadow-lg">
        <p class="text-xs text-slate-300 font-medium">Pemasukan Lunas</p>
        <p class="text-2xl font-bold text-emerald-400 mt-1">Rp<?= number_format($total_pemasukan, 0, ',', '.') ?></p>
        <p class="text-[11px] text-slate-400 mt-1">Pending: Rp<?= number_format($total_pending, 0, ',', '.') ?></p>
    </div>

    <div class="bg-[#102542] text-white rounded-2xl p-5 shadow-lg">
        <p class="text-xs text-slate-300 font-medium">Total Booking</p>
        <p class="text-2xl font-bold mt-1"><?= $total_booking ?> <span class="text-sm font-normal text-slate-300">transaksi</span></p>
        <p class="text-[11px] text-slate-400 mt-1">Bulan <?= $nama_bulan[$bulan] ?></p>
    </div>

    <div class="bg-[#102542] text-white rounded-2xl p-5 shadow-lg">
        <p class="text-xs text-slate-300 font-medium">Total Durasi Sewa</p>
        <p class="text-2xl font-bold text-sky-400 mt-1"><?= $total_jam ?> <span class="text-sm font-normal text-slate-300">jam</span></p>
        <p class="text-[11px] text-slate-400 mt-1">Akumulasi jam lapangan</p>
    </div>

    <div class="bg-[#102542] text-white rounded-2xl p-5 shadow-lg">
        <p class="text-xs text-slate-300 font-medium">Laporan Kerusakan</p>
        <p class="text-2xl font-bold text-amber-400 mt-1"><?= $total_kerusakan ?> <span class="text-sm font-normal text-slate-300">laporan</span></p>
        <p class="text-[11px] text-slate-400 mt-1">Tercatat pada bulan ini</p>
    </div>
</div>

<!-- Tabel Rincian Transaksi -->
<div class="bg-[#102542] text-white rounded-3xl shadow-xl overflow-hidden">
    <div class="px-6 py-4 border-b border-white/15 flex items-center justify-between">
        <h3 class="font-semibold text-sm">Rincian Transaksi — <?= $nama_bulan[$bulan] . ' ' . $tahun ?></h3>
        <span class="text-xs text-slate-300"><?= $total_booking ?> data ditemukan</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-white/15 text-xs uppercase text-slate-300">
                    <th class="py-3.5 px-5">Kode</th>
                    <th class="py-3.5 px-4">Tgl Main</th>
                    <th class="py-3.5 px-4">Pemesan</th>
                    <th class="py-3.5 px-4">Jadwal & Sesi</th>
                    <th class="py-3.5 px-4 text-right">Tagihan</th>
                    <th class="py-3.5 px-4 text-right">Terbayar</th>
                    <th class="py-3.5 px-5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <?php if (empty($transaksi)): ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                            Belum ada transaksi booking pada bulan <?= $nama_bulan[$bulan] . ' ' . $tahun ?>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi as $t): ?>
                        <?php
                        $kode = 'GF - ' . str_pad($t['id_booking'], 4, '0', STR_PAD_LEFT);
                        if ($t['terbayar'] >= $t['total_sewa'] && $t['total_sewa'] > 0) {
                            $status_label = '<span class="bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 text-xs font-semibold px-2.5 py-0.5 rounded-full">Lunas</span>';
                        } elseif ($t['terbayar'] > 0) {
                            $status_label = '<span class="bg-amber-500/20 text-amber-300 border border-amber-400/40 text-xs font-semibold px-2.5 py-0.5 rounded-full">DP</span>';
                        } elseif ($t['pending_bayar'] > 0) {
                            $status_label = '<span class="bg-sky-500/20 text-sky-300 border border-sky-400/40 text-xs font-semibold px-2.5 py-0.5 rounded-full">Pending</span>';
                        } else {
                            $status_label = '<span class="bg-rose-500/20 text-rose-300 border border-rose-400/40 text-xs font-semibold px-2.5 py-0.5 rounded-full">Belum Lunas</span>';
                        }
                        ?>
                        <tr class="hover:bg-white/5 transition">
                            <td class="py-3.5 px-5 font-semibold text-sky-300 whitespace-nowrap"><?= $kode ?></td>
                            <td class="py-3.5 px-4 whitespace-nowrap"><?= date('d/m/Y', strtotime($t['tngl_main'])) ?></td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium"><?= htmlspecialchars($t['nama']) ?></div>
                                <div class="text-xs text-slate-400"><?= htmlspecialchars($t['no_telp']) ?></div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div><?= substr($t['jam_mulai'], 0, 5) ?> - <?= substr($t['jam_selesai'], 0, 5) ?> (<?= $t['durasi_jam'] ?> jam)</div>
                                <div class="text-xs text-slate-400"><?= htmlspecialchars($t['sesi']) ?></div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">Rp<?= number_format($t['total_sewa'], 0, ',', '.') ?></td>
                            <td class="py-3.5 px-4 text-right font-semibold text-emerald-400 whitespace-nowrap">Rp<?= number_format($t['terbayar'], 0, ',', '.') ?></td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap"><?= $status_label ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>