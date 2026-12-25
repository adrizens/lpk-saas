<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenantId   = (int)$_SESSION['tenant_id'];
    $presensiId = (int)$_POST['presensi_id'];
    $status     = in_array($_POST['status_hadir'], ['hadir','izin','sakit','alpa'], true) ? $_POST['status_hadir'] : 'izin';
    $catatan    = trim($_POST['catatan'] ?? '');

    $upd = $pdo->prepare("
        UPDATE presensi
        SET status_hadir = ?, status_radius = 'override_admin', metode_input = 'manual_admin', catatan = ?
        WHERE id = ? AND tenant_id = ?
    ");
    $upd->execute([$status, $catatan, $presensiId, $tenantId]);

    $pdo->prepare("INSERT INTO audit_logs (tenant_id, user_id, aksi, tabel_terkait, record_id, keterangan) VALUES (?, ?, 'OVERRIDE_PRESENSI', 'presensi', ?, ?)")
        ->execute([$tenantId, $_SESSION['user_id'], $presensiId, "Ubah ke {$status}: {$catatan}"]);
}

header('Location: presensi_list.php');
exit;