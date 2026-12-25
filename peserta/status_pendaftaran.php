<?php
require_once __DIR__ . '/../config/database.php';
requirePesertaLogin();

$userId   = (int)$_SESSION['user_id'];
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);

$stmtP = $pdo->prepare("SELECT * FROM peserta WHERE user_id = ? AND tenant_id = ? LIMIT 1");
$stmtP->execute([$userId, $tenantId]);
$peserta = $stmtP->fetch();

if (!$peserta) {
    header('Location: biodata.php');
    exit;
}

// Ambil KYC terbaru
$stmtK = $pdo->prepare("SELECT * FROM verifikasi_kyc WHERE peserta_id = ? ORDER BY id DESC LIMIT 1");
$stmtK->execute([$peserta['id']]);
$kyc = $stmtK->fetch();

// Ambil enrollment aktif & jadwal pelatihan
$stmtE = $pdo->prepare("
    SELECT e.*, p.nama_program, p.gelombang
    FROM enrollments e
    JOIN programs p ON e.program_id = p.id
    WHERE e.peserta_id = ?
    ORDER BY e.id DESC LIMIT 1
");
$stmtE->execute([$peserta['id']]);
$enrollment = $stmtE->fetch();

$schedules = [];
if ($enrollment) {
    $stmtS = $pdo->prepare("SELECT * FROM program_schedules WHERE program_id = ? ORDER BY pertemuan_ke ASC");
    $stmtS->execute([$enrollment['program_id']]);
    $schedules = $stmtS->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pendaftaran &amp; Jadwal | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background-color: #DCFCE7; color: #15803D; font-weight: 600; }
        .badge-warn { background-color: #FEF3C7; color: #B45309; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar bg-white border-bottom py-2">
    <div class="container">
        <span class="navbar-brand fw-bold"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</span>
        <span class="badge rounded-pill tenant-pill px-3 py-2"><?= e($_SESSION['tenant_nama'] ?? '') ?> • Status Pendaftaran</span>
        <a href="dashboard.php" class="btn btn-primary btn-sm fw-semibold">Dashboard Peserta</a>
    </div>
</nav>

<div class="container my-4">
    <div class="row g-4 mb-4">
        <?php if (($kyc['keputusan_admin'] ?? 'menunggu') === 'disetujui'): ?>
            <div class="col-12">
                <div class="card-ui p-4 border-success border-2">
                    <span class="badge bg-success mb-2 py-2 px-3">PESERTA TERDAFTAR (DISETUJUI ADMIN LPK)</span>
                    <h4 class="fw-bold text-success mb-1">Selamat! Anda Resmi Terdaftar sebagai Peserta Pelatihan</h4>
                    <p class="small mb-3">
                        ID Peserta: <strong><?= e($peserta['id_peserta_kode']) ?></strong> •
                        Program: <strong><?= e($enrollment['nama_program'] ?? '-') ?> (<?= e($enrollment['gelombang'] ?? '-') ?>)</strong>
                    </p>
                    <a href="dashboard.php" class="btn btn-success fw-semibold px-4">Masuk Dashboard Peserta (UI-11) →</a>
                </div>
            </div>
        <?php else: ?>
            <div class="col-12">
                <div class="card-ui p-4 border-warning border-2">
                    <span class="badge badge-warn mb-2 py-2 px-3">MENUNGGU STATUS PERSETUJUAN ADMIN</span>
                    <h5 class="fw-bold">Pendaftaran Sedang Ditinjau Admin <?= e($_SESSION['tenant_nama'] ?? '') ?></h5>
                    <p class="small text-muted">Hasil AI KYC bukan keputusan akhir. Admin LPK memeriksa berkas Anda sebelum menetapkan kelulusan.</p>
                    <ul class="small mb-0">
                        <li><strong>Rekomendasi Awal AI KYC:</strong> <?= e(ucwords(str_replace('_', ' ', $kyc['rekomendasi_ai'] ?? 'menunggu'))) ?> (Face Match: <?= number_format((float)($kyc['skor_face_match'] ?? 0), 1) ?>%)</li>
                        <li><strong>Keputusan Final Admin:</strong> <?= e(ucfirst($kyc['keputusan_admin'] ?? 'menunggu')) ?></li>
                        <li><strong>Nomor Registrasi:</strong> <?= e($enrollment['kode_registrasi'] ?? '-') ?></li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-ui p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Informasi Jadwal Pelatihan</h6>
            <span class="badge <?= ($kyc['keputusan_admin'] ?? '') === 'disetujui' ? 'badge-valid' : 'badge-warn' ?>">
                <?= ($kyc['keputusan_admin'] ?? '') === 'disetujui' ? 'AKSES TERBUKA ✓' : 'MENUNGGU PERSETUJUAN' ?>
            </span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="table-light"><tr><th>SESI</th><th>TANGGAL &amp; WAKTU</th><th>MATERI &amp; INSTRUKTUR</th><th>RUANG</th></tr></thead>
                <tbody>
                    <?php if (empty($schedules)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Jadwal pertemuan belum ditambahkan oleh Admin LPK.</td></tr>
                    <?php else: ?>
                        <?php foreach ($schedules as $s): ?>
                        <tr>
                            <td class="fw-bold">Pertemuan <?= (int)$s['pertemuan_ke'] ?></td>
                            <td><?= e(date('d M Y', strtotime($s['tanggal']))) ?> (<?= e(substr($s['jam_mulai'],0,5)) ?>–<?= e(substr($s['jam_selesai'],0,5)) ?>)</td>
                            <td><?= e($s['materi']) ?> (<?= e($s['nama_instruktur']) ?>)</td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= e($s['ruang_kelas']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>