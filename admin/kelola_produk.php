<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    $current_file = basename($_SERVER['PHP_SELF']);
    header("Location: login.php?redirect=" . urlencode($current_file));
    exit;
}
require_once 'config/koneksi.php';
// ... lanjutkan kode yang sudah ada ...

$success_msg = '';
$error_msg   = '';

// 1. Proses Tambah Shift Produk Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah_produk') {
    $waktu = trim($_POST['waktu']);
    $harga = (float)$_POST['harga'];

    if (empty($waktu) || $harga <= 0) {
        $error_msg = "Nama shift waktu dan harga tarif wajib diisi dengan benar.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO produk (waktu, harga) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "sd", $waktu, $harga);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Shift produk baru berhasil ditambahkan.";
        } else {
            $error_msg = "Gagal menambahkan produk: " . mysqli_error($conn);
        }
    }
}

// 2. Proses Update Tarif / Nama Shift Produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit_produk') {
    $id_produk = (int)$_POST['id_produk'];
    $waktu     = trim($_POST['waktu']);
    $harga     = (float)$_POST['harga'];

    if ($id_produk > 0 && !empty($waktu) && $harga > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE produk SET waktu = ?, harga = ? WHERE id_produk = ?");
        mysqli_stmt_bind_param($stmt, "sdi", $waktu, $harga, $id_produk);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Tarif dan jadwal shift berhasil diperbarui.";
        } else {
            $error_msg = "Gagal memperbarui produk: " . mysqli_error($conn);
        }
    } else {
        $error_msg = "Input pembaruan produk tidak valid.";
    }
}

// 3. Proses Hapus Booking (Kelola Data Pemesanan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'hapus_booking') {
    $id_booking = (int)$_POST['id_booking'];
    if ($id_booking > 0) {
        // Hapus relasi di payment & kerusakan dulu jika ada agar tidak melanggar Foreign Key
        mysqli_query($conn, "DELETE FROM payment WHERE id_booking = $id_booking");
        mysqli_query($conn, "DELETE FROM kerusakan WHERE id_booking = $id_booking");
        
        $del = mysqli_prepare($conn, "DELETE FROM booking WHERE id_booking = ?");
        mysqli_stmt_bind_param($del, "i", $id_booking);
        if (mysqli_stmt_execute($del)) {
            $success_msg = "Data booking berhasil dihapus.";
        } else {
            $error_msg = "Gagal menghapus booking.";
        }
    }
}

// Ambil seluruh data produk
$q_produk = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk ASC");

// Ambil daftar booking terbaru untuk pengelolaan
$q_booking = mysqli_query($conn, "
    SELECT b.*, p.waktu 
    FROM booking b 
    LEFT JOIN produk p ON b.id_produk = p.id_produk 
    ORDER BY b.tngl_main DESC, b.jam_mulai ASC
");

include 'includes/header.php';
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900">Kelola Booking & Produk</h2>
    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Atur kategori shift waktu, tarif harga sewa lapangan, dan kelola data pemesanan.</p>
</div>

<?php if (!empty($success_msg)): ?>
    <div class="bg-emerald-100 border border-emerald-400 text-emerald-900 px-4 py-3 rounded-xl text-xs sm:text-sm mb-4">
        <?= htmlspecialchars($success_msg) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error_msg)): ?>
    <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-xl text-xs sm:text-sm mb-4">
        <?= htmlspecialchars($error_msg) ?>
    </div>
<?php endif; ?>

<!-- BAGIAN 1: KELOLA SHIFT PRODUK & TARIF -->
<div class="bg-[#102542] rounded-2xl p-6 shadow-xl text-white mb-6">
    <h3 class="font-bold text-base mb-4">Pengaturan Shift & Tarif Sewa (Tabel Produk)</h3>

    <!-- Form Tambah Shift Baru -->
    <form method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-white/5 p-4 rounded-xl mb-5">
        <input type="hidden" name="aksi" value="tambah_produk">
        <div>
            <label class="block text-[11px] text-slate-300 mb-1">Keterangan Shift Waktu</label>
            <input type="text" name="waktu" required placeholder="Contoh: Malam (22.00 - 24.00)" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm rounded-xl px-3.5 py-2 focus:outline-none">
        </div>
        <div>
            <label class="block text-[11px] text-slate-300 mb-1">Tarif per Jam (Rp)</label>
            <input type="number" name="harga" required min="1000" step="1000" placeholder="150000" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm rounded-xl px-3.5 py-2 focus:outline-none">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full bg-[#88c48b] hover:bg-emerald-400 text-slate-900 font-bold text-xs sm:text-sm py-2 px-4 rounded-xl transition">
                + Tambah Shift
            </button>
        </div>
    </form>

    <!-- Daftar Shift Produk yang Sudah Ada (Bisa langsung diedit) -->
    <div class="space-y-3">
        <?php while ($prod = mysqli_fetch_assoc($q_produk)): ?>
            <form method="POST" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-800/80 border border-slate-700 p-3.5 rounded-xl">
                <input type="hidden" name="aksi" value="edit_produk">
                <input type="hidden" name="id_produk" value="<?= $prod['id_produk'] ?>">
                
                <div class="flex-1">
                    <label class="block text-[10px] text-slate-400 mb-1">Shift Waktu (ID #<?= $prod['id_produk'] ?>)</label>
                    <input type="text" name="waktu" value="<?= htmlspecialchars($prod['waktu']) ?>" required class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm font-semibold rounded-lg px-3 py-1.5">
                </div>

                <div class="sm:w-48">
                    <label class="block text-[10px] text-slate-400 mb-1">Tarif / Jam (Rp)</label>
                    <input type="number" name="harga" value="<?= (int)$prod['harga'] ?>" required min="1000" step="1000" class="w-full bg-slate-200 text-slate-900 text-xs sm:text-sm font-semibold rounded-lg px-3 py-1.5">
                </div>

                <div class="sm:pt-4">
                    <button type="submit" class="w-full sm:w-auto bg-amber-300 hover:bg-amber-400 text-slate-900 font-bold text-xs px-4 py-2 rounded-lg transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        <?php endwhile; ?>
    </div>
</div>

<!-- BAGIAN 2: KELOLA DATA PEMESANAN -->
<div class="bg-[#102542] rounded-2xl p-6 shadow-xl text-white">
    <h3 class="font-bold text-base mb-4">Kelola Daftar Pemesanan (Tabel Booking)</h3>
    
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[560px]">
            <thead>
                <tr class="border-b border-slate-700 text-xs text-slate-300">
                    <th class="py-3 px-3">Kode</th>
                    <th class="py-3 px-3">Pemesan</th>
                    <th class="py-3 px-3">Jadwal Main</th>
                    <th class="py-3 px-3">Shift</th>
                    <th class="py-3 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-700/80 text-xs sm:text-sm">
                <?php while ($b = mysqli_fetch_assoc($q_booking)): ?>
                    <tr class="hover:bg-white/5">
                        <td class="py-3 px-3 font-bold"><?= sprintf("GF - %04d", $b['id_booking']) ?></td>
                        <td class="py-3 px-3">
                            <p class="font-semibold"><?= htmlspecialchars($b['nama']) ?></p>
                            <p class="text-[11px] text-slate-400"><?= htmlspecialchars($b['no_telp']) ?></p>
                        </td>
                        <td class="py-3 px-3">
                            <?= date('d/m/Y', strtotime($b['tngl_main'])) ?> 
                            (<?= substr($b['jam_mulai'], 0, 5) ?> - <?= substr($b['jam_selesai'], 0, 5) ?>)
                        </td>
                        <td class="py-3 px-3"><?= htmlspecialchars($b['waktu']) ?></td>
                        <td class="py-3 px-3 text-right">
                            <form method="POST" onsubmit="return confirm('Yakin ingin menghapus data booking ini?');">
                                <input type="hidden" name="aksi" value="hapus_booking">
                                <input type="hidden" name="id_booking" value="<?= $b['id_booking'] ?>">
                                <button type="submit" class="bg-rose-500/80 hover:bg-rose-500 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg transition">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
