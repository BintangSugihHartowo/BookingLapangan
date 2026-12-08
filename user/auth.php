<?php
if (session_status() === PHP_SESSION_NONE) {
    $umur = 60 * 60 * 24 * 30; // 30 يوم
    ini_set('session.gc_maxlifetime', (string)$umur);
    session_set_cookie_params([
        'lifetime' => $umur,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function wajib_login() {
    if (empty($_SESSION['id_user'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Silakan login terlebih dahulu'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function adalah_staf() {
    return in_array($_SESSION['role'] ?? '', ['penjaga', 'admin'], true);
}

function wajib_staf() {
    wajib_login();
    if (!adalah_staf()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Akses ditolak'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
