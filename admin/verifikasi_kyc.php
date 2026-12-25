<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];

// Statistik KYC terisolasi tenant
$totalPendaftar = (int)$pdo->query("SELECT COUNT(*) FROM peserta WHERE tenant_id = {$tenantId}")->fetchColumn();
$menunggu       = (int)$pdo->query("SELECT COUNT(*) FROM verifikasi_kyc WHERE tenant_id = {$tenantId} AND keputusan_admin = 'menunggu'")->fetchColumn();
$sesuaiAI       = (int)$pdo->query("SELECT COUNT(*) FROM verifikasi_kyc WHERE tenant_id = {$tenantId} AND rekomendasi_ai = 'terindikasi_sesuai'")->fetchColumn();
$disetujui      = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE tenant_id = {$tenantId} AND status_persetujuan = 'disetujui'")->fetchColumn();

// Daftar antrean KYC
$stmt = $pdo->prepare("
    SELECT k.*, p.nama_lengkap, p.nik, p.id_peserta_kode
    FROM verifikasi_kyc k
    JOIN peserta p ON k.peserta_id = p.id
    WHERE k.tenant_id = ?
    ORDER BY k.id DESC
");
$stmt->execute([$tenantId]);
$listKyc = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi KYC | <?= e($_SESSION['tenant_nama']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #0F172A; color: #CBD5E1; flex-shrink: 0; padding: 20px 14px; }
        .admin-sidebar .nav-link { color: #CBD5E1; border-radius: 8px; padding: 10px 14px; margin-bottom: 4px; font-size: .9rem; }
        .admin-sidebar .nav-link:hover { background: #1E293B; color: #fff; }
        .admin-sidebar .nav-link.active { background: #1D4ED8; color: #fff; font-weight: 600; }
        .admin-content { flex-grow: 1; padding: 24px; overflow-x: auto; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background: #DCFCE7; color: #15803D; font-weight: 600; }
        .badge-warn { background: #FEF3C7; color: #B45309; font-weight: 600; }
        .badge-danger-soft { background: #FEE2E2; color: #B91C1C; font-weight: 600; }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <div class="admin-sidebar">
        <h6 class="fw-bold text-white mb-0"><?= e(strtoupper($_SESSION['tenant_nama'])) ?></h6>
        <small class="text-info d-block mb-4">Isolasi Tenant (<?= e($_SESSION['kode_tenant']) ?>)</small>
        <nav class="nav flex-column">
            <a class="nav-link active" href="verifikasi_kyc.php"><i class="bi bi-shield-check me-2"></i>Verifikasi KYC</a>
            <a class="nav-link" href="persetujuan_program.php"><i class="bi bi-person-check me-2"></i>Persetujuan Peserta</a>
            <a class="nav-link" href="presensi_list.php"><i class="bi bi-camera me-2"></i>Daftar Presensi</a>
            <a class="nav-link" href="upload_sertifikat.php"><i class="bi bi-award me-2"></i>Upload Sertifikat</a>
            <a class="nav-link" href="laporan_dinas.php"><i class="bi bi-file-earmark-pdf me-2"></i>Laporan Dinas</a>
            <hr class="border-secondary">
            <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i>Keluar</a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="alert alert-info py-2 small mb-4">
            <strong>ISOLASI DATA TENANT AKTIF: <?= e(strtoupper($_SESSION['tenant_nama'])) ?> (tenant_id = <?= e($_SESSION['kode_tenant']) ?>)</strong>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card-ui p-3 border-top border-primary border-4"><small class="text-muted">Total Pendaftar</small><h4 class="fw-bold mb-0"><?= $totalPendaftar ?> Peserta</h4></div></div>
            <div class="col-6 col-md-3"><div class="card-ui p-3 border-top border-warning border-4"><small class="text-muted">Menunggu Admin</small><h4 class="fw-bold mb-0"><?= $menunggu ?> Berkas</h4></div></div>
            <div class="col-6 col-md-3"><div class="card-ui p-3 border-top border-info border-4"><small class="text-muted">Terindikasi Sesuai</small><h4 class="fw-bold mb-0"><?= $sesuaiAI ?> Berkas</h4></div></div>
            <div class="col-6 col-md-3"><div class="card-ui p-3 border-top border-success border-4"><small class="text-muted">Peserta Terdaftar</small><h4 class="fw-bold mb-0"><?= $disetujui ?> Peserta</h4></div></div>
        </div>

        <div class="card-ui p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">Daftar Pemeriksaan Hasil Verifikasi AI KYC</h5>
                <a href="export_excel.php?jenis=kyc" class="btn btn-outline-success btn-sm">↓ Export KYC Excel</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>PESERTA &amp; NIK</th>
                            <th>KEASLIAN</th>
                            <th>OCR NIK</th>
                            <th>FACE MATCH</th>
                            <th>REKOMENDASI AI</th>
                            <th>KEPUTUSAN</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($listKyc)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada berkas verifikasi KYC masuk.</td></tr>
                        <?php else: ?>
                            <?php foreach ($listKyc as $k): ?>
                                <tr>
                                    <td><strong><?= e($k['nama_lengkap']) ?></strong><br><span class="text-muted"><?= e($k['nik']) ?></span></td>
                                    <td><?= number_format((float)$k['skor_keaslian_ktp'], 0) ?>%</td>
                                    <td><?= $k['nik_cocok'] ? '<span class="text-success fw-semibold">Cocok</span>' : '<span class="text-danger">Selisih</span>' ?></td>
                                    <td class="fw-bold"><?= number_format((float)$k['skor_face_match'], 1) ?>%</td>
                                    <td>
                                        <?php if ($k['rekomendasi_ai'] === 'terindikasi_sesuai'): ?>
                                            <span class="badge badge-valid">Terindikasi Sesuai</span>
                                        <?php elseif ($k['rekomendasi_ai'] === 'perlu_periksa_ulang'): ?>
                                            <span class="badge badge-warn">Perlu Periksa Ulang</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger-soft">Tidak Sesuai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= e(ucfirst($k['keputusan_admin'])) ?></span></td>
                                    <td><a href="detail_kyc.php?id=<?= (int)$k['id'] ?>" class="btn btn-primary btn-sm">Periksa →</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>