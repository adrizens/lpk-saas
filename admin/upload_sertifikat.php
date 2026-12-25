<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];
$notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enrollment_id'], $_FILES['file_pdf'])) {
    $enId = (int)$_POST['enrollment_id'];
    $noSert = trim($_POST['nomor_sertifikat'] ?? '');

    if ($_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $slug = $_SESSION['tenant_slug'] ?? 'default';
            $dir  = __DIR__ . '/../uploads/sertifikat/' . $slug . '/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);

            $fname   = 'sertif_' . $enId . '_' . date('YmdHis') . '.pdf';
            $relPath = 'uploads/sertifikat/' . $slug . '/' . $fname;
            if (move_uploaded_file($_FILES['file_pdf']['tmp_name'], $dir . $fname)) {
                $upd = $pdo->prepare("
                    UPDATE enrollments
                    SET nomor_sertifikat = ?, file_sertifikat_path = ?, status_sertifikat = 'terbit',
                        status_pelatihan = 'lulus', tgl_terbit_sertifikat = CURDATE()
                    WHERE id = ? AND tenant_id = ?
                ");
                $upd->execute([$noSert, $relPath, $enId, $tenantId]);
                $notif = 'Sertifikat PDF berhasil diunggah dan langsung tersedia di dashboard peserta.';
            }
        } else {
            $notif = 'File sertifikat wajib berformat PDF.';
        }
    }
}

$stmt = $pdo->prepare("
    SELECT e.*, p.nama_lengkap, pr.nama_program, pr.gelombang
    FROM enrollments e
    JOIN peserta p ON e.peserta_id = p.id
    JOIN programs pr ON e.program_id = pr.id
    WHERE e.tenant_id = ? AND e.status_persetujuan = 'disetujui'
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
    <title>Upload Sertifikat | <?= e($_SESSION['tenant_nama']) ?></title>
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
    </style>
</head>
<body>
<div class="admin-wrapper">
    <div class="admin-sidebar">
        <h6 class="fw-bold text-white mb-0"><?= e(strtoupper($_SESSION['tenant_nama'])) ?></h6>
        <small class="text-info d-block mb-4">Isolasi Tenant (<?= e($_SESSION['kode_tenant']) ?>)</small>
        <nav class="nav flex-column">
            <a class="nav-link" href="verifikasi_kyc.php"><i class="bi bi-shield-check me-2"></i>Verifikasi KYC</a>
            <a class="nav-link" href="persetujuan_program.php"><i class="bi bi-person-check me-2"></i>Persetujuan Peserta</a>
            <a class="nav-link" href="presensi_list.php"><i class="bi bi-camera me-2"></i>Daftar Presensi</a>
            <a class="nav-link active" href="upload_sertifikat.php"><i class="bi bi-award me-2"></i>Upload Sertifikat</a>
            <a class="nav-link" href="laporan_dinas.php"><i class="bi bi-file-earmark-pdf me-2"></i>Laporan Dinas</a>
            <hr class="border-secondary">
            <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-left me-2"></i>Keluar</a>
        </nav>
    </div>

    <div class="admin-content">
        <h4 class="fw-bold mb-1">Upload Sertifikat Peserta per Program Pelatihan</h4>
        <p class="text-muted small mb-3">Unggah file sertifikat PDF per peserta agar otomatis muncul di dashboard peserta.</p>

        <?php if ($notif): ?>
            <div class="alert alert-success py-2 small"><?= e($notif) ?></div>
        <?php endif; ?>

        <div class="card-ui p-4">
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>PESERTA &amp; PROGRAM</th><th>STATUS</th><th>NOMOR &amp; FILE PDF SERTIFIKAT</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['nama_lengkap']) ?></strong><br>
                                <span class="text-muted"><?= e($r['nama_program']) ?> (<?= e($r['gelombang']) ?>)</span>
                            </td>
                            <td>
                                <?php if ($r['status_sertifikat'] === 'terbit'): ?>
                                    <span class="badge badge-valid">Terbit</span>
                                    <div class="mt-1"><a href="../<?= e($r['file_sertifikat_path']) ?>" target="_blank" class="small">Lihat PDF</a></div>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                                    <input type="hidden" name="enrollment_id" value="<?= (int)$r['id'] ?>">
                                    <input type="text" name="nomor_sertifikat" class="form-control form-control-sm" style="max-width:190px;" placeholder="NO: SRT-KM-2027-001" value="<?= e($r['nomor_sertifikat']) ?>" required>
                                    <input type="file" name="file_pdf" class="form-control form-control-sm" style="max-width:210px;" accept="application/pdf" required>
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold">Upload PDF</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">Belum ada peserta yang disetujui mengikuti program.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>