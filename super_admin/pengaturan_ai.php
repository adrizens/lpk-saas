<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../admin/index.php');
    exit;
}

$notif = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $minFace = (float)$_POST['min_face_match_score'];
    $minBlur = (float)$_POST['min_blur_score'];
    $prov    = trim($_POST['ocr_provider']);
    $live    = isset($_POST['liveness_required']) ? 1 : 0;

    $pdo->prepare("UPDATE ai_configs SET min_face_match_score = ?, min_blur_score = ?, ocr_provider = ?, liveness_required = ?")
        ->execute([$minFace, $minBlur, $prov, $live]);
    $notif = 'Konfigurasi AI global berhasil diperbarui.';
}

$cfg = $pdo->query("SELECT * FROM ai_configs LIMIT 1")->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaturan AI Global | Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-4" style="max-width: 560px;">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">← Kembali Super Admin</a>
    <div class="card p-4">
        <h5 class="fw-bold mb-3">Konfigurasi Ambang Batas AI KYC</h5>
        <?php if ($notif): ?><div class="alert alert-success py-2 small"><?= e($notif) ?></div><?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Minimum Face Match Score (%)</label>
                <input type="number" step="0.1" name="min_face_match_score" class="form-control" value="<?= e($cfg['min_face_match_score']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Minimum Ketajaman / Blur Score (%)</label>
                <input type="number" step="0.1" name="min_blur_score" class="form-control" value="<?= e($cfg['min_blur_score']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Provider OCR</label>
                <input type="text" name="ocr_provider" class="form-control" value="<?= e($cfg['ocr_provider']) ?>" required>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" name="liveness_required" id="liveReq" <?= $cfg['liveness_required'] ? 'checked' : '' ?>>
                <label class="form-check-label small" for="liveReq">Wajibkan Liveness Check saat Selfie</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">Simpan Konfigurasi AI</button>
        </form>
    </div>
</div>
</body>
</html>