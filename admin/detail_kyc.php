<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];
$kycId    = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT k.*, p.nama_lengkap, p.nik, p.tempat_lahir, p.tanggal_lahir, p.alamat_ktp, p.id_peserta_kode
    FROM verifikasi_kyc k
    JOIN peserta p ON k.peserta_id = p.id
    WHERE k.id = ? AND k.tenant_id = ?
    LIMIT 1
");
$stmt->execute([$kycId, $tenantId]);
$kyc = $stmt->fetch();

if (!$kyc) {
    header('Location: verifikasi_kyc.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keputusan = $_POST['keputusan'] ?? 'menunggu';
    $catatan   = trim($_POST['catatan_admin'] ?? '');
    $jalur     = ($keputusan === 'minta_perbaikan') ? 'A' : 'none';

    $upd = $pdo->prepare("
        UPDATE verifikasi_kyc
        SET keputusan_admin = ?, jalur_perbaikan = ?, catatan_admin = ?,
            diperiksa_oleh = ?, tgl_diperiksa = NOW()
        WHERE id = ? AND tenant_id = ?
    ");
    $upd->execute([$keputusan, $jalur, $catatan, $_SESSION['user_id'], $kycId, $tenantId]);

    $statusPeserta = match ($keputusan) {
        'disetujui'       => 'terverifikasi',
        'minta_perbaikan' => 'perbaikan',
        'ditolak'         => 'ditolak',
        default           => 'menunggu'
    };
    $pdo->prepare("UPDATE peserta SET status_kyc_global = ? WHERE id = ?")->execute([$statusPeserta, $kyc['peserta_id']]);

    // Audit log
    $pdo->prepare("INSERT INTO audit_logs (tenant_id, user_id, aksi, tabel_terkait, record_id, keterangan) VALUES (?, ?, ?, 'verifikasi_kyc', ?, ?)")
        ->execute([$tenantId, $_SESSION['user_id'], strtoupper($keputusan) . '_KYC', $kycId, $catatan]);

    header('Location: verifikasi_kyc.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemeriksaan KYC | <?= e($_SESSION['tenant_nama']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background: #DCFCE7; color: #15803D; font-weight: 600; }
    </style>
</head>
<body>
<div class="container my-4">
    <a href="verifikasi_kyc.php" class="btn btn-outline-secondary btn-sm mb-3">← Kembali ke Antrean KYC</a>

    <div class="card-ui p-4 mb-4">
        <h5 class="fw-bold mb-1">Detail Pemeriksaan KYC: <?= e($kyc['nama_lengkap']) ?> (<?= e($kyc['id_peserta_kode']) ?>)</h5>
        <small class="text-muted d-block mb-3">NIK Input: <?= e($kyc['nik']) ?></small>

        <div class="row g-4">
            <div class="col-md-6">
                <h6 class="fw-bold small">Foto KTP Terunggah</h6>
                <img src="../<?= e($kyc['file_ktp_path']) ?>" class="img-fluid rounded border mb-2" style="max-height:240px;width:100%;object-fit:cover;">
                <div class="d-flex gap-2">
                    <span class="badge badge-valid w-50 py-2">Keaslian: <?= number_format((float)$kyc['skor_keaslian_ktp'], 0) ?>%</span>
                    <span class="badge badge-valid w-50 py-2">Face Match: <?= number_format((float)$kyc['skor_face_match'], 1) ?>%</span>
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold small">Foto Selfie Liveness</h6>
                <?php if (!empty($kyc['file_selfie_path'])): ?>
                    <img src="../<?= e($kyc['file_selfie_path']) ?>" class="img-fluid rounded border mb-2" style="max-height:240px;width:100%;object-fit:cover;">
                <?php else: ?>
                    <div class="alert alert-secondary small">Belum ada foto selfie.</div>
                <?php endif; ?>
                <div class="p-2 bg-light border rounded small">
                    <strong>OCR NIK:</strong> <?= e($kyc['ocr_nik']) ?> (<?= $kyc['nik_cocok'] ? 'Cocok ✓' : 'Selisih' ?>)<br>
                    <strong>OCR Nama:</strong> <?= e($kyc['ocr_nama']) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card-ui p-4 border-primary border-2">
        <span class="badge bg-primary mb-2 py-2 px-3">KEPUTUSAN FINAL ADMIN LPK (HUMAN-IN-THE-LOOP)</span>
        <form method="POST">
            <textarea name="catatan_admin" class="form-control mb-3" rows="2" placeholder="Catatan verifikasi admin..."><?= e($kyc['catatan_admin']) ?></textarea>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="keputusan" value="disetujui" class="btn btn-success fw-semibold px-4">✓ Setujui KYC</button>
                <button type="submit" name="keputusan" value="minta_perbaikan" class="btn btn-warning fw-semibold">↻ Minta Perbaikan (Jalur A)</button>
                <button type="submit" name="keputusan" value="ditolak" class="btn btn-danger fw-semibold">✕ Tolak Pendaftaran</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>