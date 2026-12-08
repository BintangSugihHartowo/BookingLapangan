<?php
require_once 'config/koneksi.php';

// Ambil daftar sesi dari tabel produk untuk opsi filter
$produk_list = [];
$q_produk = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk ASC");
while ($row = mysqli_fetch_assoc($q_produk)) {
    $produk_list[] = $row;
}

// Tangkap parameter filter dari URL
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';
$tgl_main   = isset($_GET['tgl_main']) ? $_GET['tgl_main'] : '';
$filter_sesi = isset($_GET['sesi']) ? (int)$_GET['sesi'] : 0;
$status     = isset($_GET['status']) ? $_GET['status'] : '';

// Bangun query dinamis sesuai filter yang dipilih
// Bangun query dinamis sesuai filter yang dipilih
$sql = "
    SELECT
        b.*,
        p.waktu,

        ROUND(
            TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * p.harga
        ) AS total_tagihan,

        COALESCE(pay.total_terverifikasi, 0) AS terbayar,

        CASE
            WHEN COALESCE(pay.total_terverifikasi, 0) >=
                ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * p.harga)
                AND ROUND(TIME_TO_SEC(TIMEDIFF(b.jam_selesai, b.jam_mulai)) / 3600 * p.harga) > 0
            THEN 'Lunas'
            ELSE 'Belum Lunas'
        END AS status_bayar

    FROM booking b

    LEFT JOIN produk p
        ON b.id_produk = p.id_produk

    LEFT JOIN (
        SELECT
            id_booking,
            SUM(jumlah_bayar) AS total_terverifikasi
        FROM payment
        WHERE status_bayar IN (
            'Lunas',
            'Terverifikasi',
            'Verified',
            'Paid'
        )
        GROUP BY id_booking
    ) pay ON b.id_booking = pay.id_booking

    WHERE 1=1
";

$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (b.nama LIKE ? OR b.no_telp LIKE ?)";
    $like = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($tgl_main !== '') {
    $sql .= " AND b.tngl_main = ?";
    $params[] = $tgl_main;
    $types .= "s";
}

if ($filter_sesi > 0) {
    $sql .= " AND b.id_produk = ?";
    $params[] = $filter_sesi;
    $types .= "i";
}

if ($status !== '') {
    $sql .= " HAVING status_bayar = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY b.id_booking DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$bulan_singkat = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];

include 'includes/header.php';
?>

<!-- Header Halaman -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900">Daftar Booking</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Lapangan Garuda Futsal Purbalingga</p>
    </div>
    <div class="flex items-center gap-2.5">
        <a href="index.php" class="bg-white/90 hover:bg-white text-slate-800 border border-slate-300 text-xs sm:text-sm font-semibold px-4 py-2 rounded-full shadow-sm transition">
            Lihat Linimasa
        </a>
        <a href="tambah_booking.php" class="bg-[#102542] hover:bg-[#1b3a66] text-white text-xs sm:text-sm font-semibold px-5 py-2 rounded-full shadow-sm transition">
            + Tambah Booking
        </a>
    </div>
</div>

<!-- Bar Pencarian & Filter -->
<form method="GET" class="bg-[#102542] rounded-2xl p-4 shadow-lg mb-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <!-- Input Cari Nama / No Telp -->
        <div class="lg:col-span-2">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau no.telp..." class="w-full bg-slate-200 text-slate-900 placeholder-slate-500 text-xs sm:text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <!-- Filter Tanggal Main -->
        <div>
            <input type="date" name="tgl_main" value="<?= htmlspecialchars($tgl_main) ?>" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
        </div>

        <!-- Filter Sesi -->
        <div>
            <select name="sesi" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="0">Semua sesi</option>
                <?php foreach ($produk_list as $p): ?>
                    <option value="<?= $p['id_produk'] ?>" <?= $filter_sesi === (int)$p['id_produk'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['waktu']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filter Status & Tombol Terapkan -->
        <div class="flex gap-2">
            <select name="status" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <option value="">Semua Status</option>
                <option value="Lunas" <?= $status === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="Belum Lunas" <?= $status === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
            </select>
            <button type="submit" class="bg-[#88c48b] hover:bg-emerald-400 text-slate-900 font-bold text-xs px-4 py-2.5 rounded-xl shrink-0 transition">
                Filter
            </button>
        </div>
    </div>

    <?php if ($search !== '' || $tgl_main !== '' || $filter_sesi > 0 || $status !== ''): ?>
        <div class="mt-2.5 flex justify-end">
            <a href="daftar_booking.php" class="text-[11px] text-slate-300 hover:text-white underline">Reset semua filter</a>
        </div>
    <?php endif; ?>
</form>

<!-- Tabel Daftar Booking -->
<div class="bg-[#102542] rounded-2xl shadow-xl text-white overflow-x-auto">
    <table class="w-full text-left border-collapse min-w-[640px]">
        <thead>
            <tr class="border-b border-slate-700 text-xs font-bold text-slate-200">
                <th class="py-4 px-6">Kode Booking</th>
                <th class="py-4 px-4">Pelanggan</th>
                <th class="py-4 px-4">Tgl Main</th>
                <th class="py-4 px-4">Jam</th>
                <th class="py-4 px-4">Sesi</th>
                <th class="py-4 px-4">Tgl Booking</th>
                <th class="py-4 px-6">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-700/80 text-xs sm:text-sm">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): 
                    $kode_booking = sprintf("GF - %04d", $row['id_booking']);
                    $tgl_main_fmt = date('d/m/Y', strtotime($row['tngl_main']));
                    $jam_fmt      = str_replace(':', '.', substr($row['jam_mulai'], 0, 5) . '-' . substr($row['jam_selesai'], 0, 5));
                    $ts_book      = strtotime($row['tgl_booking']);
                    $tgl_book_fmt = date('d', $ts_book) . ' ' . $bulan_singkat[date('m', $ts_book)] . ' ' . date('Y', $ts_book);
                    $is_lunas     = ($row['status_bayar'] === 'Lunas');
                ?>
                    <tr
                        class="hover:bg-white/10 transition cursor-pointer"
                        data-href="tiket.php?id_booking=<?= (int)$row['id_booking'] ?>"
                        onclick="window.location.href=this.dataset.href"
                        onkeydown="if(event.key === 'Enter') window.location.href=this.dataset.href"
                        tabindex="0"
                        role="link"
                        aria-label="Lihat tiket <?= htmlspecialchars($kode_booking) ?>"
                    >
                        <td class="py-4 px-6 font-bold">
                            <a href="tiket.php?id_booking=<?= $row['id_booking'] ?>" class="hover:text-emerald-300 underline decoration-slate-500">
                                <?= $kode_booking ?>
                            </a>
                        </td>
                        <td class="py-4 px-4">
                            <p class="font-semibold"><?= htmlspecialchars($row['nama']) ?></p>
                            <p class="text-[11px] text-slate-400"><?= htmlspecialchars($row['no_telp']) ?></p>
                        </td>
                        <td class="py-4 px-4 text-slate-200"><?= $tgl_main_fmt ?></td>
                        <td class="py-4 px-4 text-slate-200"><?= $jam_fmt ?></td>
                        <td class="py-4 px-4 text-slate-200"><?= htmlspecialchars($row['waktu']) ?></td>
                        <td class="py-4 px-4 text-slate-200"><?= $tgl_book_fmt ?></td>
                        <td class="py-4 px-6 font-bold">
                            <?php if ($is_lunas): ?>
                                <span class="text-[#6ee787]">Lunas</span>
                            <?php else: ?>
                                <span class="text-[#e57373]">Belum Lunas</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="py-8 px-6 text-center text-slate-300 text-sm">
                        Tidak ada data booking yang sesuai dengan filter pencarian.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>