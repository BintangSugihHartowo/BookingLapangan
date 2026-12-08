<?php
require_once 'config/koneksi.php';

$id_booking = isset($_GET['id_booking']) ? (int)$_GET['id_booking'] : 0;
if ($id_booking <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare($conn, "
    SELECT b.*, p.waktu, p.harga, pay.jenis_bayar, pay.total_tagihan, pay.jumlah_bayar, pay.status_bayar
    FROM booking b
    LEFT JOIN produk p ON b.id_produk = p.id_produk
    LEFT JOIN payment pay ON b.id_booking = pay.id_booking
    WHERE b.id_booking = ?
");
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    header("Location: index.php");
    exit;
}
// Jika status pembayaran belum dikonfirmasi Admin, arahkan ke halaman pending.php
$status_sekarang = $data['status_bayar'] ?? 'Pending';
if (!in_array($status_sekarang, ['Lunas', 'Belum Lunas'])) {
    header("Location: tiket.php?id_booking=" . $id_booking);
    exit;
}

$durasi = (int)((strtotime($data['jam_selesai']) - strtotime($data['jam_mulai'])) / 3600);
if ($durasi < 1) $durasi = 1;

$total_tagihan = isset($data['total_tagihan']) && $data['total_tagihan'] > 0
    ? (float)$data['total_tagihan']
    : ($durasi * (float)$data['harga']);

// Jika sudah dikonfirmasi lunas oleh admin,
// anggap seluruh tagihan sudah dibayar.
$status_sekarang = strtolower(trim($data['status_bayar'] ?? ''));

if ($status_sekarang === 'lunas') {
    $sudah_dibayar = $total_tagihan;
} else {
    $sudah_dibayar = isset($data['jumlah_bayar'])
        ? (float)$data['jumlah_bayar']
        : 0;
}

$sisa_tagihan = max(0, $total_tagihan - $sudah_dibayar);

$hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$bulan_indo = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
$ts = strtotime($data['tngl_main']);
$tgl_main_lengkap = $hari_indo[date('l', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan_indo[date('m', $ts)] . ' ' . date('Y', $ts);

$kode_booking = sprintf("GF - %04d", $data['id_booking']);
$no_booking   = sprintf("#%04d", $data['id_booking']);

include 'includes/header.php';
?>

<style>
    @media print {
        header, .no-print {
            display: none !important;
        }
        body {
            background: #e0f2fe !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="max-w-xl mx-auto">
    <!-- Ikon Centang & Ucapan Terima Kasih -->
    <div class="text-center mb-6">
        <div class="w-12 h-12 rounded-full bg-[#b7d1b8] border border-emerald-500 text-slate-900 flex items-center justify-center mx-auto mb-3 shadow-sm">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-slate-900">Terima Kasih</h2>
        <p class="text-xs text-slate-600 mt-1">Booking Anda sudah Terkonfirmasi . Sampai jumpa di lapangan.</p>
    </div>

    <!-- Kartu Atas: Detail Booking -->
    <div class="bg-[#102542] rounded-2xl p-5 sm:p-6 shadow-lg text-white mb-4">
        <div class="flex items-center justify-between text-[11px] font-bold tracking-wider uppercase text-slate-300 mb-3">
            <span>DETAIL BOOKING</span>
            <span>No. Booking <?= $no_booking ?></span>
        </div>

        <!-- Kotak Kode Booking Hijau Lembut -->
        <div class="bg-[#b7d1b8] text-slate-900 rounded-xl p-4 text-center mb-5">
            <p class="text-[11px] font-semibold text-slate-700">Kode Booking</p>
            <p class="text-2xl sm:text-3xl font-bold tracking-wide my-0.5"><?= $kode_booking ?></p>
            <p class="text-[11px] text-slate-700">Simpan dan unduh kode ini dan tunjukkan ke penjaga saat datang main</p>
        </div>

        <!-- Grid 2x2 Info Main -->
        <div class="grid grid-cols-2 gap-y-4 gap-x-4 text-xs sm:text-sm">
            <div>
                <p class="text-[11px] text-slate-400">Tanggal main</p>
                <p class="font-bold mt-0.5"><?= $tgl_main_lengkap ?></p>
            </div>
            <div>
                <p class="text-[11px] text-slate-400">Jam</p>
                <p class="font-bold mt-0.5"><?= substr($data['jam_mulai'], 0, 5) ?> - <?= substr($data['jam_selesai'], 0, 5) ?> (<?= $durasi ?> jam)</p>
            </div>
            <div>
                <p class="text-[11px] text-slate-400">Sesi</p>
                <p class="font-bold mt-0.5"><?= htmlspecialchars($data['waktu']) ?> . Rp<?= number_format($data['harga'], 0, ',', '.') ?>/jam</p>
            </div>
            <div>
                <p class="text-[11px] text-slate-400">Lapangan</p>
                <p class="font-bold mt-0.5">Lapangan Futsal</p>
            </div>
        </div>
    </div>

    <!-- Kartu Bawah: Rincian Pembayaran -->
    <div class="bg-slate-100/95 rounded-2xl p-5 sm:p-6 shadow-lg text-slate-800 border border-white">
        <p class="text-[11px] font-bold tracking-wider uppercase text-slate-500 mb-3">RINCIAN PEMBAYARAN</p>

        <div class="space-y-2 text-xs sm:text-sm">
            <div class="flex justify-between">
                <span class="font-semibold text-slate-700">Total Tagihan</span>
                <span class="font-bold text-slate-900">Rp<?= number_format($total_tagihan, 0, ',', '.') ?></span>
            </div>
            <div class="flex justify-between">
                <span class="font-semibold text-slate-700">Sudah Dibayar</span>
                <span class="font-bold text-slate-900">Rp<?= number_format($sudah_dibayar, 0, ',', '.') ?></span>
            </div>
        </div>

        <hr class="my-3.5 border-slate-300">

        <div class="flex justify-between items-center text-sm sm:text-base mb-4">
            <span class="font-bold text-slate-900">Sisa Tagihan</span>
            <span class="font-bold text-slate-900">Rp<?= number_format($sisa_tagihan, 0, ',', '.') ?></span>
        </div>

        <?php if ($sisa_tagihan > 0): ?>
            <div class="bg-rose-100/90 border border-rose-300 text-rose-900 text-[11px] text-center rounded-xl py-2.5 px-4 mb-4">
                Sisa tagihan dibayar saat datang main (cash), atau transfer ke rekening di bawah sebelum jam main.
            </div>
        <?php endif; ?>

        <p class="text-[10px] font-bold tracking-wider uppercase text-slate-500 mb-2">REKENING PEMBAYARAN</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="border border-slate-300 bg-white/80 rounded-xl p-3">
                <p class="text-[11px] text-slate-500">Bank BRI</p>
                <p class="font-bold text-xs sm:text-sm text-slate-900 mt-0.5">1234-01-567890-53-1</p>
                <p class="text-[11px] text-slate-600">a. n. Budi Prasetyo</p>
            </div>
            <div class="border border-slate-300 bg-white/80 rounded-xl p-3">
                <p class="text-[11px] text-slate-500">DANA</p>
                <p class="font-bold text-xs sm:text-sm text-slate-900 mt-0.5">0878-0009-9855</p>
                <p class="text-[11px] text-slate-600">a. n. Budi Prasetyo</p>
            </div>
        </div>
    </div>

    <!-- Tombol Aksi Bawah (Tidak ikut tercetak saat diunduh) -->
    <div class="no-print flex flex-wrap items-center justify-center gap-3 mt-6">
        <a href="index.php" class="bg-slate-300/90 hover:bg-slate-300 text-slate-900 font-semibold text-xs sm:text-sm px-5 py-2.5 rounded-full transition">
            Lihat Jadwal
        </a>
        <a href="tambah_booking.php" class="bg-[#102542] hover:bg-[#1b3a66] text-white font-semibold text-xs sm:text-sm px-6 py-2.5 rounded-full transition">
            Booking lagi
        </a>
        <button onclick="window.print()" class="bg-slate-300/90 hover:bg-slate-300 text-slate-900 font-semibold text-xs sm:text-sm px-5 py-2.5 rounded-full flex items-center gap-1.5 transition">
            <span>Unduh</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"></path>
            </svg>
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>