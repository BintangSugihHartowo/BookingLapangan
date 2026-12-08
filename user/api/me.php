<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../auth.php';

wajib_login();

echo json_encode(['nama' => $_SESSION['nama'], 'role' => $_SESSION['role']], JSON_UNESCAPED_UNICODE);
