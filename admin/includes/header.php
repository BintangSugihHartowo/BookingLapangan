<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = !empty($_SESSION['is_admin']) || !empty($_SESSION['garuda_admin']) || !empty($_SESSION['login']) || !empty($_SESSION['admin']) || !empty($_SESSION['username']);

$jumlah_pending = 0;
if ($is_admin && isset($conn)) {
    $q_pend = mysqli_query($conn, "SELECT COUNT(*) AS total FROM payment WHERE status_bayar = 'Pending'");
    if ($q_pend) {
        $jumlah_pending = (int)mysqli_fetch_assoc($q_pend)['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Garuda Futsal - Sistem Booking & Operasional</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #dbeafe;
            background-image: url('assets/img/bg-futsal.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        main h2 {
            color: #102542 !important;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.85);
        }

        main h2 + p {
            color: #1e293b !important;
            font-weight: 600;
            text-shadow: 0 1px 6px rgba(255, 255, 255, 0.9);
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 flex flex-col">

    <header class="bg-white/30 backdrop-blur-xl border-b border-white/40 shadow-sm sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between gap-4">

            <a href="verifikasi_payment.php" class="flex items-center gap-3">
                <img src="assets/img/logo.jpg" alt="Logo Garuda Futsal" class="w-11 h-11 rounded-full object-cover shadow-sm bg-[#102542]">
                <div>
                    <h1 class="font-bold text-lg leading-tight text-slate-900">Garuda Futsal</h1>
                    <p class="text-xs font-semibold text-slate-900">Panel Admin & Penjaga</p>
                </div>
            </a>

            <nav class="hidden md:flex items-center bg-white/40 backdrop-blur-md border border-white/50 p-1 rounded-full text-sm shadow-sm">
                <?php if ($is_admin): ?>
                    <a href="verifikasi_payment.php" class="px-4 py-1.5 rounded-full transition flex items-center gap-1.5 <?= $current_page == 'verifikasi_payment.php' ? 'bg-[#102542] text-white font-semibold shadow-sm' : 'text-slate-800 font-medium hover:bg-white/40' ?>">
                        <span>Verifikasi</span>
                        <?php if ($jumlah_pending > 0): ?>
                            <span class="bg-amber-500 text-slate-950 text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                                <?= $jumlah_pending ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="kelola_produk.php" class="px-4 py-1.5 rounded-full transition <?= $current_page == 'kelola_produk.php' ? 'bg-[#102542] text-white font-semibold shadow-sm' : 'text-slate-800 font-medium hover:bg-white/40' ?>">
                        Kelola
                    </a>
                    <a href="daftar_booking.php" class="px-4 py-1.5 rounded-full transition <?= $current_page == 'daftar_booking.php' ? 'bg-[#102542] text-white font-semibold shadow-sm' : 'text-slate-800 font-medium hover:bg-white/40' ?>">
                        Riwayat Booking
                    </a>
                    <a href="kerusakan.php" class="px-4 py-1.5 rounded-full transition <?= $current_page == 'kerusakan.php' ? 'bg-[#102542] text-white font-semibold shadow-sm' : 'text-slate-800 font-medium hover:bg-white/40' ?>">
                        Kerusakan
                    </a>
                <?php endif; ?>
                <a href="laporan_bulanan.php" class="px-4 py-1.5 rounded-full transition text-slate-800 font-medium hover:bg-white/40">
                    Laporan Bulanan &nearr;
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <?php if ($is_admin): ?>
                    <div class="flex items-center gap-2 bg-white/40 backdrop-blur-md border border-white/50 px-3 py-1.5 rounded-full text-xs sm:text-sm font-semibold text-slate-900 shadow-sm">
                        <span class="w-6 h-6 rounded-full bg-amber-800 text-white text-xs font-bold flex items-center justify-center">B</span>
                        <span class="hidden sm:inline">Bagus . Penjaga</span>
                    </div>
                    <a href="logout.php" class="bg-rose-600/90 hover:bg-rose-700 text-white text-xs font-semibold px-3.5 py-2 rounded-full shadow-sm transition">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="bg-[#102542] hover:bg-[#1b3a66] text-white text-xs sm:text-sm font-semibold px-4 py-2 rounded-full shadow-sm transition">
                        Login Penjaga
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">