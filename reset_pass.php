<?php
require_once __DIR__ . '/config/database.php';

$hashBaru = password_hash('123456', PASSWORD_BCRYPT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = ?");
$stmt->execute([$hashBaru]);

echo "Berhasil! Semua akun demo sekarang menggunakan password: <b>123456</b>";