<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya auto-redirect jika dibuka langsung tanpa parameter ?redirect=
if (empty($_GET['redirect']) && (!empty($_SESSION['is_admin']) || !empty($_SESSION['garuda_admin']))) {
    header("Location: verifikasi_payment.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['is_admin']        = true;
        $_SESSION['garuda_admin']    = true;
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['logged_in']       = true;
        $_SESSION['admin_login']     = true;
        $_SESSION['admin']           = true;
        $_SESSION['login']           = true;
        $_SESSION['status']          = 'login';
        $_SESSION['role']            = 'admin';
        $_SESSION['id_admin']        = 1;
        $_SESSION['user']            = 'admin';
        $_SESSION['username']        = 'Bagus . Penjaga';

        $tujuan = !empty($_GET['redirect']) ? basename($_GET['redirect']) : 'verifikasi_payment.php';
        header("Location: " . $tujuan);
        exit;
    } else {
        $error = 'Username atau kata sandi admin salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Penjaga - Garuda Futsal</title>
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
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-[#102542]/95 backdrop-blur-xl border border-white/20 rounded-3xl p-8 shadow-2xl text-white">
        <div class="flex flex-col items-center text-center mb-6">
            <img src="assets/img/logo.jpg" alt="Logo Garuda Futsal" class="w-16 h-16 rounded-full object-cover shadow-md border-2 border-white/30 mb-3">
            <h1 class="text-xl font-bold tracking-tight">Login Penjaga</h1>
            <p class="text-xs text-slate-300 mt-1">Garuda Futsal — Panel Pengelolaan & Verifikasi</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="bg-rose-500/20 border border-rose-400 text-rose-200 text-xs px-4 py-3 rounded-xl mb-4 text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Username</label>
                <input type="text" name="username" required autofocus placeholder="Masukkan username"
                       class="w-full bg-white/10 border border-white/20 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Kata Sandi</label>
                <input type="password" name="password" required placeholder="Masukkan kata sandi"
                       class="w-full bg-white/10 border border-white/20 rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-400">
            </div>

            <button type="submit"
                    class="w-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm py-3 rounded-full shadow-lg transition mt-2">
                Masuk ke Dashboard Admin
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-white/10 text-center">
            <a href="../user/index.html" class="text-xs text-slate-300 hover:text-white transition">
                &larr; Kembali ke Halaman User
            </a>
        </div>
    </div>

</body>
</html>