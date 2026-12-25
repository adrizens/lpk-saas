<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/ai_helper.php';
requirePesertaLogin();

$userId   = (int)$_SESSION['user_id'];
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);

// Ambil data peserta aktif
$stmtP = $pdo->prepare("SELECT * FROM peserta WHERE user_id = ? AND tenant_id = ? LIMIT 1");
$stmtP->execute([$userId, $tenantId]);
$peserta = $stmtP->fetch();

if (!$peserta) {
    header('Location: biodata.php');
    exit;
}

// Ambil ambang batas AI dari konfigurasi global Super Admin
$aiCfg = $pdo->query("SELECT * FROM ai_configs LIMIT 1")->fetch();
$minBlurScore = (float)($aiCfg['min_blur_score'] ?? 65.00);

$error = '';
$hasilCek = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_ktp'])) {
    if ($_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengunggah foto KTP. Pastikan ukuran file tidak melebihi batas server.';
    } else {
        $allowedExt = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            $error = 'Format file wajib JPG, JPEG, atau PNG.';
        } else {
            $slug = $_SESSION['tenant_slug'] ?? 'default';
            $uploadDir = __DIR__ . '/../uploads/ktp/' . $slug . '/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = 'ktp_' . $peserta['id'] . '_' . date('YmdHis') . '.' . $ext;
            $fullPath = $uploadDir . $fileName;
            $relPath  = 'uploads/ktp/' . $slug . '/' . $fileName;

            if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $fullPath)) {
                // Simulasi AI Document Authenticity Check berbasis resolusi & ukuran file
                $imgInfo = @getimagesize($fullPath);
                $width   = $imgInfo[0] ?? 0;
                $height  = $imgInfo[1] ?? 0;
                $sizeKb  = filesize($fullPath) / 1024;

                $isBlur    = ($width < 300 || $height < 200 || $sizeKb < 15);
                $analisis  = cekKetajamanGambarGD($fullPath);
                $blurScore = $analisis['blur_score'];
                $asliScore = $analisis['asli_score'];
                $isValid   = ($blurScore >= $minBlurScore && $asliScore >= 70.0) ? 1 : 0;
                $alasan    = $isValid ? null : 'Ketajaman teks KTP rendah / resolusi terlalu kecil (Blur Score ' . number_format($blurScore, 0) . '/100).';

                // Simpan atau perbarui record verifikasi_kyc
                $enrollmentId = $_SESSION['enrollment_id'] ?? null;
                $ins = $pdo->prepare("
                    INSERT INTO verifikasi_kyc (
                        tenant_id, peserta_id, enrollment_id, file_ktp_path,
                        skor_keaslian_ktp, skor_ketajaman_blur, is_dokumen_valid, alasan_tolak_dokumen,
                        jalur_perbaikan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $tenantId, $peserta['id'], $enrollmentId, $relPath,
                    $asliScore, $blurScore, $isValid, $alasan,
                    $isValid ? 'none' : 'B'
                ]);
                $kycId = (int)$pdo->lastInsertId();
                $_SESSION['kyc_id'] = $kycId;

                $hasilCek = [
                    'path'       => '../' . $relPath,
                    'asli_score' => $asliScore,
                    'blur_score' => $blurScore,
                    'is_valid'   => $isValid,
                    'alasan'     => $alasan
                ];
            } else {
                $error = 'Tidak dapat menyimpan file ke folder uploads.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Langkah 2: Upload KTP &amp; Cek Keaslian AI | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background-color: #DCFCE7; color: #15803D; font-weight: 600; }
        .badge-danger-soft { background-color: #FEE2E2; color: #B91C1C; font-weight: 600; }
        .kyc-stepper { display: flex; justify-content: space-between; position: relative; }
        .kyc-stepper::before { content: ''; position: absolute; top: 15px; left: 5%; right: 5%; height: 2px; background: #CBD5E1; z-index: 0; }
        .step-item { position: relative; z-index: 1; text-align: center; flex: 1; }
        .step-circle { width: 32px; height: 32px; border-radius: 50%; background: #E2E8F0; color: #475569; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; font-size: .85rem; margin-bottom: 4px; }
        .step-item.active .step-circle { background: #1D4ED8; color: #fff; }
        .step-item.done .step-circle { background: #15803D; color: #fff; }
        .step-label { font-size: .78rem; color: #64748B; font-weight: 600; }
        .step-item.active .step-label { color: #1D4ED8; }
    </style>
</head>
<body>

<nav class="navbar bg-white border-bottom py-2">
    <div class="container">
        <span class="navbar-brand fw-bold"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</span>
        <span class="badge rounded-pill tenant-pill px-3 py-2"><?= e($_SESSION['tenant_nama'] ?? '') ?> • Cek Keaslian KTP</span>
        <a href="../logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
    </div>
</nav>

<div class="container my-4">
    <div class="card-ui p-3 mb-4">
        <div class="kyc-stepper">
            <div class="step-item done"><div class="step-circle">✓</div><div class="step-label">Biodata &amp; Program</div></div>
            <div class="step-item active"><div class="step-circle">2</div><div class="step-label">Upload KTP &amp; Cek AI</div></div>
            <div class="step-item"><div class="step-circle">3</div><div class="step-label">AI OCR &amp; Validasi</div></div>
            <div class="step-item"><div class="step-circle">4</div><div class="step-label">Selfie &amp; Face Match</div></div>
            <div class="step-item"><div class="step-circle">5</div><div class="step-label">Status Persetujuan</div></div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Upload -->
        <div class="col-12 col-lg-6">
            <div class="card-ui p-4 h-100">
                <h5 class="fw-bold mb-1">Upload Foto KTP Asli (Jalur Connector B)</h5>
                <p class="text-muted small mb-3">AI akan memeriksa ketajaman &amp; keaslian dokumen sebelum menjalankan proses OCR.</p>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih File Foto KTP (JPG/PNG)</label>
                        <input type="file" name="foto_ktp" class="form-control" accept="image/jpeg,image/png" required>
                        <small class="text-muted">Pastikan foto terang, tidak terpotong, dan bukan hasil fotokopi.</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="biodata.php" class="btn btn-outline-secondary w-50">← Kembali Biodata</a>
                        <button type="submit" class="btn btn-primary w-50 fw-semibold">Unggah &amp; Cek AI</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Hasil AI Authenticity Check -->
        <div class="col-12 col-lg-6">
            <div class="card-ui p-4 h-100 <?= $hasilCek ? ($hasilCek['is_valid'] ? 'border-success border-2' : 'border-danger border-2') : '' ?>">
                <?php if (!$hasilCek): ?>
                    <h6 class="fw-bold mb-2">Hasil AI Document Authenticity Check</h6>
                    <div class="alert alert-secondary small mb-0">
                        Silakan unggah foto KTP di sebelah kiri untuk memulai pemeriksaan keaslian dokumen oleh AI.
                    </div>
                <?php elseif ($hasilCek['is_valid']): ?>
                    <span class="badge badge-valid w-100 py-2 mb-3">SKENARIO [Y]: DOKUMEN VALID → LANJUT KE AI OCR</span>
                    <img src="<?= e($hasilCek['path']) ?>" alt="Preview KTP" class="img-fluid rounded border mb-3" style="max-height: 200px; object-fit: cover; width: 100%;">
                    <div class="bg-light p-3 rounded border small mb-3">
                        <div class="d-flex justify-content-between mb-1"><span>✓ Deteksi Manipulasi / Editan</span><span class="badge badge-valid">ASLI (<?= number_format($hasilCek['asli_score'], 0) ?>%)</span></div>
                        <div class="d-flex justify-content-between"><span>✓ Ketajaman Citra (Anti-Blur)</span><span class="badge badge-valid">JELAS (<?= number_format($hasilCek['blur_score'], 0) ?>%)</span></div>
                    </div>
                    <a href="ocr_validasi.php" class="btn btn-success w-100 fw-semibold">Lanjut Proses AI OCR (UI-05) →</a>
                <?php else: ?>
                    <span class="badge badge-danger-soft w-100 py-2 mb-3">SKENARIO [T → B]: TIDAK VALID → UNGGAH ULANG KTP</span>
                    <div class="alert alert-danger small mb-3">
                        <strong>Dokumen Ditolak — Alasan AI Authenticity:</strong><br>
                        <?= e($hasilCek['alasan']) ?>
                    </div>
                    <button type="button" class="btn btn-secondary w-100" disabled>OCR Terkunci — Silakan Unggah Ulang</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>