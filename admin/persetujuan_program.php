<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enrollment_id'], $_POST['aksi'])) {
    $enId = (int)$_POST['enrollment_id'];
    $aksi = $_POST['aksi'] === 'setujui' ? 'disetujui' : 'ditolak';
    $statusPel = $aksi === 'disetujui' ? 'berjalan' : 'terdaftar';

    $upd = $pdo->prepare("
        UPDATE enrollments
        SET status_persetujuan = ?, status_pelatihan = ?, disetujui_oleh = ?, tgl_disetujui = NOW()
        WHERE id = ? AND tenant_id = ?
    ");
    $upd->execute([$aksi, $statusPel, $_SESSION['user_id'], $enId, $tenantId]);
    header('Location: persetujuan_program.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT e.*, p.nama_lengkap, p.id_peserta_kode, p.status_kyc_global, pr.nama_program, pr.gelombang
    FROM enrollments e
    JOIN peserta p ON e.peserta_id = p.id
    JOIN programs pr ON e.program_id = pr.id
    WHERE e.tenant_id = ?
    ORDER BY e.id DESC
");
$stmt->execute([$tenantId]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Peserta | <?= e($_SESSION['tenant_nama']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #0F172A; color: #CBD5E1; flex-shrink: 0; padding: 20px 14px; }
        .admin-sidebar .nav-link { color: #CBD5E1; border-radius: 8px; padding: 10px 14px; margin-bottom: 4px; font-size: .9rem; }
        .admin-sidebar .nav-link.active { background: #1D4ED8; color: #fff; font-weight: 600; }
        .admin-content { flex-grow: 1; padding: 24px; overflow-x: auto; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background: #DCFCE7; color: #15803D; font-weight: 600; }
        .badge-warn { background: #FEF3C7; color: #B45309; font-weight: 600; }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <div class="admin-sidebar">
        <h6 class="fw-bold text-white mb-0"><?= e(strtoupper($_SESSION['tenant_nama'])) ?></h6>
        <small class="text-info d-block mb-4">Isolasi Tenant (<?= e($_SESSION['kode_tenant']) ?>)</small>
        <nav class="nav flex-column">
            <a class="nav-link" href="verifikasi_kyc.php"><i class="bi bi-shield-check me-2"></i>Verifikasi KYC</a>
            <a class="nav-link active" href="persetujuan_program.php"><i class="bi bi-person-check me-2"></i>Persetujuan Peserta</a>
            <a class="nav-link" href="presensi_list.php"><i class="bi bi-camera me-2"></i>Daftar Presensi</a>
            <a class="nav-link" href="upload_sertifikat.php"><i class="bi bi-award me-2"></i>Upload Sertifikat</a>
            <a class="nav-link" href="laporan_dinas.php"><i class="bi bi-file-earmark-pdf me-2"></i>Laporan Dinas</a>
            <hr class="border-secondary">
            <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i>Keluar</a>
        </nav>
    </div>

    <div class="admin-content">
        <h4 class="fw-bold mb-1">Persetujuan Peserta Mengikuti Program Pelatihan</h4>
        <p class="text-muted small mb-4">Menetapkan peserta yang telah lolos KYC untuk resmi masuk ke kelas program &amp; gelombang.</p>

        <div class="card-ui p-4">
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>PESERTA &amp; ID</th><th>STATUS KYC</th><th>PROGRAM &amp; GEL.</th><th>STATUS IKUT</th><th>AKSI</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= e($r['nama_lengkap']) ?></strong><br><span class="text-muted"><?= e($r['id_peserta_kode']) ?></span></td>
                            <td><span class="badge <?= $r['status_kyc_global'] === 'terverifikasi' ? 'badge-valid' : 'badge-warn' ?>"><?= e(ucfirst($r['status_kyc_global'])) ?></span></td>
                            <td><?= e($r['nama_program']) ?><br><span class="text-muted"><?= e($r['gelombang']) ?></span></td>
                            <td><span class="badge <?= $r['status_persetujuan'] === 'disetujui' ? 'badge-valid' : 'badge-warn' ?>"><?= e(ucfirst($r['status_persetujuan'])) ?></span></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="enrollment_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" name="aksi" value="setujui" class="btn btn-success btn-sm me-1">Setujui</button>
                                    <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada antrean pendaftaran program.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>