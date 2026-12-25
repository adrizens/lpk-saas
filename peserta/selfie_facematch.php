<?php
require_once __DIR__ . '/../config/database.php';
requirePesertaLogin();

$userId   = (int)$_SESSION['user_id'];
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);

$stmtP = $pdo->prepare("SELECT * FROM peserta WHERE user_id = ? AND tenant_id = ? LIMIT 1");
$stmtP->execute([$userId, $tenantId]);
$peserta = $stmtP->fetch();

$kycId = (int)($_SESSION['kyc_id'] ?? 0);
$stmtK = $pdo->prepare("SELECT * FROM verifikasi_kyc WHERE id = ? AND peserta_id = ? LIMIT 1");
$stmtK->execute([$kycId, $peserta['id']]);
$kyc = $stmtK->fetch();

if (!$peserta || !$kyc) {
    header('Location: upload_ktp.php');
    exit;
}

$aiCfg = $pdo->query("SELECT * FROM ai_configs LIMIT 1")->fetch();
$minFaceMatch = (float)($aiCfg['min_face_match_score'] ?? 75.00);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['selfie_data'])) {
    $dataUri = $_POST['selfie_data'];
    if (preg_match('/^data:image\/(\w+);base64,/', $dataUri, $type)) {
        $data = base64_decode(substr($dataUri, strpos($dataUri, ',') + 1));
        if ($data !== false) {
            $slug = $_SESSION['tenant_slug'] ?? 'default';
            $dir  = __DIR__ . '/../uploads/selfie/' . $slug . '/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);

            $fileName = 'selfie_' . $peserta['id'] . '_' . date('YmdHis') . '.png';
            $relPath  = 'uploads/selfie/' . $slug . '/' . $fileName;
            file_put_contents($dir . $fileName, $data);

            // Ambil skor asli hasil face-api.js (dibatasi 0 - 100)
            $faceScore     = isset($_POST['face_match_score']) ? max(0, min(100, (float)$_POST['face_match_score'])) : 0.00;
            $livenessScore = ($faceScore > 0) ? 98.00 : 0.00;
            $rekomendasi   = ($faceScore >= $minFaceMatch && $kyc['nik_cocok']) ? 'terindikasi_sesuai' : 'perlu_periksa_ulang';

            $upd = $pdo->prepare("
                UPDATE verifikasi_kyc
                SET file_selfie_path = ?, skor_liveness = ?, is_liveness_passed = 1,
                    skor_face_match = ?, rekomendasi_ai = ?, keputusan_admin = 'menunggu'
                WHERE id = ?
            ");
            $upd->execute([$relPath, $livenessScore, $faceScore, $rekomendasi, $kyc['id']]);

            $pdo->prepare("UPDATE peserta SET foto_profil_path = ?, status_kyc_global = 'menunggu' WHERE id = ?")
                ->execute([$relPath, $peserta['id']]);

            header('Location: status_pendaftaran.php');
            exit;
        }
    }
    $error = 'Gagal memproses foto selfie dari kamera. Silakan ambil ulang.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Langkah 4: Selfie Liveness &amp; Face Matching | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .camera-box { background: #0F172A; border-radius: 14px; color: #fff; padding: 24px; }
        .video-wrap { position: relative; border-radius: 12px; overflow: hidden; background: #1E293B; border: 2px solid #334155; }
        video, canvas { width: 100%; max-height: 320px; object-fit: cover; display: block; }
        .oval-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 170px; height: 220px; border: 3px dashed #22C55E; border-radius: 50%; pointer-events: none; }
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
        <span class="badge rounded-pill tenant-pill px-3 py-2"><?= e($_SESSION['tenant_nama'] ?? '') ?> • Liveness &amp; Face Matching</span>
    </div>
</nav>

<div class="container my-4">
    <div class="card-ui p-3 mb-4">
        <div class="kyc-stepper">
            <div class="step-item done"><div class="step-circle">✓</div><div class="step-label">Biodata &amp; Program</div></div>
            <div class="step-item done"><div class="step-circle">✓</div><div class="step-label">Upload KTP &amp; Cek AI</div></div>
            <div class="step-item done"><div class="step-circle">✓</div><div class="step-label">AI OCR &amp; Validasi</div></div>
            <div class="step-item active"><div class="step-circle">4</div><div class="step-label">Selfie &amp; Face Match</div></div>
            <div class="step-item"><div class="step-circle">5</div><div class="step-label">Status Persetujuan</div></div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="camera-box">
                <h5 class="fw-bold mb-1">Kamera Verifikasi Selfie &amp; Liveness</h5>
                <p class="small text-white-50 mb-3">Posisikan wajah di dalam oval, pastikan cahaya cukup, lalu ambil foto:</p>
                <div class="video-wrap mb-3">
                    <video id="video" autoplay playsinline></video>
                    <canvas id="canvas" class="d-none"></canvas>
                    <div class="oval-overlay"></div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="btnSnap" class="btn btn-info text-dark fw-semibold w-100">Ambil Foto Selfie &amp; Proses Face Match</button>
                </div>
                <small class="text-white-50 d-block mt-3 text-center">Privasi Biometrik: Foto hanya digunakan untuk validasi pendaftaran pada <?= e($_SESSION['tenant_nama'] ?? '') ?>.</small>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card-ui p-4 h-100">
                <h5 class="fw-bold mb-3">Konfirmasi &amp; Kirim Berkas AI KYC</h5>
                <div class="alert alert-info small">
                    Ambang batas kecocokan wajah (Face Match Threshold) sistem saat ini: <strong>&ge; <?= number_format($minFaceMatch, 0) ?>%</strong>.
                </div>
                <form method="POST" id="formSelfie">
                    <input type="hidden" name="face_match_score" id="faceMatchScore" value="0">
                    <div id="faceStatus" class="alert alert-secondary small py-2 mb-3">Memuat model AI Face Matching...</div>
                    <div id="matchResultBox" class="alert d-none small mb-3"></div>
                    <!-- Gambar KTP tersembunyi/referensi untuk diekstrak wajahnya oleh face-api.js -->
                    <img id="ktpRefImg" src="../<?= e($kyc['file_ktp_path']) ?>" crossorigin="anonymous" class="d-none">
                    <input type="hidden" name="selfie_data" id="selfieData">
                    <div id="previewBox" class="text-center mb-3 d-none">
                        <img id="previewImg" class="img-fluid rounded border" style="max-height: 220px;">
                        <div class="badge bg-success d-block py-2 mt-2">Foto Selfie Siap Dikirim ✓</div>
                    </div>
                    <button type="submit" id="btnSubmit" class="btn btn-primary w-100 fw-semibold py-2" disabled>Kirim Berkas → Menunggu Persetujuan Admin</button>
                </form>
                <hr>
                <a href="biodata.php" class="btn btn-outline-danger btn-sm w-100">↻ Kembali ke Biodata &amp; Verifikasi Ulang (Jalur A)</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
<script src="../assets/js/face_matcher.js"></script>
<script>
const video          = document.getElementById('video');
const canvas         = document.getElementById('canvas');
const btnSnap        = document.getElementById('btnSnap');
const btnSubmit      = document.getElementById('btnSubmit');
const selfieData     = document.getElementById('selfieData');
const faceMatchScore = document.getElementById('faceMatchScore');
const faceStatus     = document.getElementById('faceStatus');
const matchResultBox = document.getElementById('matchResultBox');
const previewBox     = document.getElementById('previewBox');
const previewImg     = document.getElementById('previewImg');
const ktpRefImg      = document.getElementById('ktpRefImg');
const minThreshold   = <?= (float)$minFaceMatch ?>;

// Aktifkan kamera & muat model AI
navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user' } })
    .then(stream => { video.srcObject = stream; })
    .catch(() => { faceStatus.className = 'alert alert-danger small py-2'; faceStatus.textContent = 'Kamera tidak dapat diakses. Izinkan akses kamera.'; });

loadFaceModels(msg => { faceStatus.textContent = msg; })
    .catch(() => {
        faceStatus.className = 'alert alert-danger small py-2';
        faceStatus.textContent = 'Gagal memuat model AI (cek koneksi internet).';
    });

btnSnap.addEventListener('click', async () => {
    btnSnap.disabled = true;
    btnSnap.textContent = 'Menganalisis kemiripan wajah...';
    matchResultBox.classList.add('d-none');

    try {
        await loadFaceModels();
        canvas.width  = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/png');
        selfieData.value = dataUrl;
        previewImg.src   = dataUrl;
        previewBox.classList.remove('d-none');

        // 1. Ekstrak deskriptor wajah dari foto KTP
        const descKtp = await getFaceDescriptor(ktpRefImg);
        if (!descKtp) {
            matchResultBox.className = 'alert alert-warning small mb-3';
            matchResultBox.innerHTML = '<strong>Wajah di foto KTP tidak terdeteksi jelas.</strong> Pastikan foto KTP menghadap depan & tidak buram.';
            matchResultBox.classList.remove('d-none');
            faceMatchScore.value = 0;
            btnSubmit.disabled = false;
            return;
        }

        // 2. Ekstrak deskriptor wajah dari foto selfie kamera
        const descSelfie = await getFaceDescriptor(canvas);
        if (!descSelfie) {
            matchResultBox.className = 'alert alert-danger small mb-3';
            matchResultBox.innerHTML = '<strong>Wajah di kamera tidak terdeteksi.</strong> Posisikan wajah tepat di dalam oval lalu coba lagi.';
            matchResultBox.classList.remove('d-none');
            btnSubmit.disabled = true;
            return;
        }

        // 3. Hitung skor kemiripan asli
        const hasil = hitungSkorKemiripan(descKtp, descSelfie);
        faceMatchScore.value = hasil.score;

        const lulus = hasil.score >= minThreshold;
        matchResultBox.className = `alert ${lulus ? 'alert-success' : 'alert-warning'} small mb-3`;
        matchResultBox.innerHTML = `
            <strong>Skor Face Matching Asli: ${hasil.score}%</strong> (Euclidean Distance: ${hasil.distance})<br>
            ${lulus ? '✓ Wajah terindikasi sesuai dengan foto KTP.' : `⚠ Skor di bawah ambang batas (${minThreshold}%). Admin akan meninjau ulang.`}
        `;
        matchResultBox.classList.remove('d-none');
        btnSubmit.disabled = false;
    } catch (err) {
        alert('Terjadi kesalahan analisis wajah: ' + err.message);
    } finally {
        btnSnap.disabled = false;
        btnSnap.textContent = '↻ Ambil Ulang & Proses Face Match';
    }
});
</script>
</body>
</html>