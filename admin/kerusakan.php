<?php
require_once 'config/koneksi.php';

$error_msg = '';
$success_msg = '';

// Proses simpan laporan kerusakan baru
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barang       = trim($_POST['barang']);
    $deskripsi    = trim($_POST['deskripsi']);
    $tngl_laporan = $_POST['tngl_laporan'];
    $id_booking   = (int)$_POST['id_booking'];

    if (empty($barang) || empty($deskripsi) || empty($tngl_laporan) || $id_booking <= 0) {
        $error_msg = "Semua kolom laporan kerusakan wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO kerusakan (barang, deskripsi, tngl_laporan, id_booking) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssi", $barang, $deskripsi, $tngl_laporan, $id_booking);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: kerusakan.php?saved=1");
            exit;
        } else {
            $error_msg = "Gagal menyimpan laporan: " . mysqli_error($conn);
        }
    }
}

// Ambil daftar booking untuk pilihan dropdown "Booking Terkait"
$booking_options = [];
$q_book = mysqli_query($conn, "SELECT id_booking, nama, tngl_main, jam_mulai, jam_selesai FROM booking ORDER BY tngl_main DESC, id_booking DESC");
while ($b = mysqli_fetch_assoc($q_book)) {
    $booking_options[] = $b;
}

// Ambil riwayat laporan kerusakan beserta info booking terkait
$q_rusak = mysqli_query($conn, "
    SELECT k.*, b.nama, b.tngl_main, b.jam_mulai, b.jam_selesai
    FROM kerusakan k
    LEFT JOIN booking b ON k.id_booking = b.id_booking
    ORDER BY k.tngl_laporan DESC, k.id_laporan DESC
");

$bulan_singkat = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$hari_ini = date('Y-m-d');

include 'includes/header.php';
?>

<!-- Header Halaman -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900">Laporan Kerusakan</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Riwayat laporan kerusakan fasilitas Garuda Futsal.</p>
    </div>
    <button type="button" id="btnToggleForm" class="bg-[#102542] hover:bg-[#1b3a66] text-white text-xs sm:text-sm font-semibold px-5 py-2.5 rounded-full shadow-sm transition self-start sm:self-auto">
        + Tambah Laporan
    </button>
</div>

<?php if (isset($_GET['saved'])): ?>
    <div class="bg-emerald-100 border border-emerald-400 text-emerald-900 px-4 py-3 rounded-xl text-xs sm:text-sm mb-4">
        Laporan kerusakan baru berhasil disimpan.
    </div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
    <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-xl text-xs sm:text-sm mb-4">
        <?= htmlspecialchars($error_msg) ?>
    </div>
<?php endif; ?>

<!-- Form Tambah Laporan Baru (Tersembunyi secara default, muncul saat klik + Tambah Laporan) -->
<div id="boxFormKerusakan" class="<?= !empty($error_msg) ? '' : 'hidden' ?> bg-[#102542] rounded-2xl p-6 sm:p-7 shadow-xl text-white mb-6">
    <h3 class="font-bold text-base mb-4">Tambah Laporan Baru</h3>

    <form method="POST" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Nama Barang -->
            <div>
                <label class="block text-xs font-medium text-slate-200 mb-1.5">Nama Barang</label>
                <input type="text" name="barang" required placeholder="Contoh: Bola Futsal, Gawang" class="w-full bg-slate-200 text-slate-900 placeholder-slate-500 text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            </div>

            <!-- Booking Terkait -->
            <div>
                <label class="block text-xs font-medium text-slate-200 mb-1.5">Booking Terkait</label>
                <select name="id_booking" required class="w-full bg-slate-200 text-slate-900 text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <option value="">-- Pilih jadwal booking terkait --</option>
                    <?php foreach ($booking_options as $opt): 
                        $ts_opt = strtotime($opt['tngl_main']);
                        $tgl_opt = date('d', $ts_opt) . ' ' . $bulan_singkat[date('m', $ts_opt)];
                        $jam_opt = str_replace(':', '.', substr($opt['jam_mulai'], 0, 5) . '-' . substr($opt['jam_selesai'], 0, 5));
                    ?>
                        <option value="<?= $opt['id_booking'] ?>">
                            <?= htmlspecialchars($opt['nama']) ?> - <?= $tgl_opt ?> , <?= $jam_opt ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Deskripsi Kerusakan -->
        <div>
            <label class="block text-xs font-medium text-slate-200 mb-1.5">Deskripsi Kerusakan</label>
            <input type="text" name="deskripsi" maxlength="100" required placeholder="Jelaskan kondisi kerusakan fasilitas..." class="w-full bg-slate-200 text-slate-900 placeholder-slate-500 text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <!-- Tanggal Laporan -->
        <div class="sm:w-1/2">
            <label class="block text-xs font-medium text-slate-200 mb-1.5">Tanggal Laporan</label>
            <input type="date" name="tngl_laporan" readonly value="<?= $hari_ini ?>" required class="w-full bg-slate-200 text-slate-900 text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            <p class="text-[10px] text-slate-400 mt-1">Otomatis diisi tanggal hari ini</p>
        </div>

        <!-- Tombol Batal & Simpan -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <button type="button" id="btnBatalForm" class="bg-white hover:bg-slate-100 text-slate-900 font-semibold text-xs sm:text-sm px-6 py-2.5 rounded-full transition">
                Batal
            </button>
            <button type="submit" class="bg-slate-300 hover:bg-emerald-400 text-slate-900 font-bold text-xs sm:text-sm px-6 py-2.5 rounded-full transition">
                Simpan Laporan
            </button>
        </div>
    </form>
</div>

<!-- Daftar Riwayat Laporan Kerusakan -->
<div class="bg-[#102542] rounded-2xl shadow-xl text-white divide-y divide-slate-700/80 overflow-hidden">
    <?php if (mysqli_num_rows($q_rusak) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($q_rusak)): 
            $ts_lap = strtotime($row['tngl_laporan']);
            $tgl_lap_fmt = date('d', $ts_lap) . ' ' . $bulan_singkat[date('m', $ts_lap)] . ' ' . date('Y', $ts_lap);

            $info_booking = '';
            if (!empty($row['nama'])) {
                $ts_b = strtotime($row['tngl_main']);
                $tgl_b = date('d', $ts_b) . ' ' . $bulan_singkat[date('m', $ts_b)];
                $jam_b = str_replace(':', '.', substr($row['jam_mulai'], 0, 5) . '–' . substr($row['jam_selesai'], 0, 5));
                $info_booking = " . Terkait booking: " . htmlspecialchars($row['nama']) . " ($tgl_b, $jam_b)";
            }
        ?>
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-white/5 transition">
                <div>
                    <p class="font-bold text-sm text-white"><?= htmlspecialchars($row['barang']) ?></p>
                    <p class="text-xs text-slate-300 mt-0.5">
                        <?= htmlspecialchars($row['deskripsi']) ?><?= $info_booking ?>
                    </p>
                </div>
                <span class="text-xs text-slate-300 shrink-0 sm:text-right">
                    <?= $tgl_lap_fmt ?>
                </span>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="p-8 text-center text-sm text-slate-300">
            Belum ada laporan kerusakan fasilitas yang tercatat.
        </div>
    <?php endif; ?>
</div>

<script>
    const btnToggleForm = document.getElementById('btnToggleForm');
    const btnBatalForm = document.getElementById('btnBatalForm');
    const boxFormKerusakan = document.getElementById('boxFormKerusakan');

    function toggleKerusakanForm() {
        const isHidden = boxFormKerusakan.classList.contains('hidden');
        if (isHidden) {
            boxFormKerusakan.classList.remove('hidden');
            btnToggleForm.textContent = 'Tutup Form';
        } else {
            boxFormKerusakan.classList.add('hidden');
            btnToggleForm.textContent = '+ Tambah Laporan';
        }
    }

    btnToggleForm.addEventListener('click', toggleKerusakanForm);
    btnBatalForm.addEventListener('click', () => {
        boxFormKerusakan.classList.add('hidden');
        btnToggleForm.textContent = '+ Tambah Laporan';
    });
</script>

<?php include 'includes/footer.php'; ?>