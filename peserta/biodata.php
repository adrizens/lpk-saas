<?php
require_once __DIR__ . '/../config/database.php';
requirePesertaLogin();

$userId    = (int)$_SESSION['user_id'];
$tenantId  = (int)($_SESSION['tenant_id'] ?? 0);
$programId = (int)($_SESSION['program_id'] ?? 0);

// Ambil data biodata peserta yang sudah ada (jika kembali dari Jalur Connector A)
$stmtP = $pdo->prepare("SELECT * FROM peserta WHERE user_id = ? AND tenant_id = ? LIMIT 1");
$stmtP->execute([$userId, $tenantId]);
$peserta = $stmtP->fetch();

// Cek apakah ada catatan revisi jalur A
$revisiMsg = '';
if ($peserta) {
    $stmtK = $pdo->prepare("SELECT catatan_admin FROM verifikasi_kyc WHERE peserta_id = ? AND jalur_perbaikan = 'A' ORDER BY id DESC LIMIT 1");
    $stmtK->execute([$peserta['id']]);
    $rowK = $stmtK->fetch();
    if ($rowK) {
        $revisiMsg = $rowK['catatan_admin'] ?: 'Hasil verifikasi AI tidak sesuai. Perbaiki NIK/Nama yang selisih dengan KTP, lalu lanjutkan ke Upload KTP & Selfie ulang.';
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nik        = preg_replace('/\D/', '', $_POST['nik'] ?? '');
    $nama       = strtoupper(trim($_POST['nama_lengkap'] ?? ''));
    $tempat     = strtoupper(trim($_POST['tempat_lahir'] ?? ''));
    $tglLahir   = $_POST['tanggal_lahir'] ?? '';
    $jk         = $_POST['jenis_kelamin'] ?? 'Laki-laki';
    $pendidikan = trim($_POST['pendidikan_terakhir'] ?? '');
    $alamat     = trim($_POST['alamat_ktp'] ?? '');
    $noHp       = trim($_POST['no_hp'] ?? '');

    if (strlen($nik) !== 16 || $nama === '' || $tempat === '' || $tglLahir === '' || $alamat === '') {
        $error = 'NIK wajib tepat 16 digit angka dan seluruh kolom bertanda (*) wajib diisi.';
    } else {
        if ($peserta) {
            // Update biodata (Jalur Connector A)
            $upd = $pdo->prepare("
                UPDATE peserta SET nik = ?, nama_lengkap = ?, tempat_lahir = ?, tanggal_lahir = ?,
                jenis_kelamin = ?, pendidikan_terakhir = ?, alamat_ktp = ?, no_hp = ?
                WHERE id = ? AND tenant_id = ?
            ");
            $upd->execute([$nik, $nama, $tempat, $tglLahir, $jk, $pendidikan, $alamat, $noHp, $peserta['id'], $tenantId]);
            $_SESSION['peserta_id'] = (int)$peserta['id'];
        } else {
            // Insert peserta baru
            $idKode = 'PST-' . date('Y') . '-' . str_pad((string)rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $ins = $pdo->prepare("
                INSERT INTO peserta (user_id, tenant_id, id_peserta_kode, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, pendidikan_terakhir, alamat_ktp, no_hp, status_kyc_global)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'belum')
            ");
            $ins->execute([$userId, $tenantId, $idKode, $nik, $nama, $tempat, $tglLahir, $jk, $pendidikan, $alamat, $noHp]);
            $pesertaId = (int)$pdo->lastInsertId();
            $_SESSION['peserta_id'] = $pesertaId;

            // Buat relasi awal enrollment jika program dipilih
            if ($programId > 0) {
                $kodeReg = 'REG-' . strtoupper(substr($_SESSION['tenant_slug'] ?? 'LPK', 0, 2)) . '-' . date('Y') . '-' . rand(1000, 9999);
                $insE = $pdo->prepare("
                    INSERT IGNORE INTO enrollments (kode_registrasi, tenant_id, peserta_id, program_id, status_persetujuan, status_pelatihan)
                    VALUES (?, ?, ?, ?, 'menunggu', 'terdaftar')
                ");
                $insE->execute([$kodeReg, $tenantId, $pesertaId, $programId]);
                $_SESSION['enrollment_id'] = (int)$pdo->lastInsertId();
            }
        }

        header('Location: upload_ktp.php'); // Lanjut ke Tahap 2 (UI-04)
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Langkah 1: Melengkapi Biodata | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .kyc-stepper { display: flex; justify-content: space-between; position: relative; }
        .kyc-stepper::before { content: ''; position: absolute; top: 15px; left: 5%; right: 5%; height: 2px; background: #CBD5E1; z-index: 0; }
        .step-item { position: relative; z-index: 1; text-align: center; flex: 1; }
        .step-circle { width: 32px; height: 32px; border-radius: 50%; background: #E2E8F0; color: #475569; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; font-size: .85rem; margin-bottom: 4px; }
        .step-item.active .step-circle { background: #1D4ED8; color: #fff; }
        .step-label { font-size: .78rem; color: #64748B; font-weight: 600; }
        .step-item.active .step-label { color: #1D4ED8; }
    </style>
</head>
<body>

<nav class="navbar bg-white border-bottom py-2">
    <div class="container">
        <span class="navbar-brand fw-bold"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</span>
        <span class="badge rounded-pill tenant-pill px-3 py-2"><?= e($_SESSION['tenant_nama'] ?? 'Tenant Aktif') ?></span>
        <a href="../logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
    </div>
</nav>

<div class="container my-4">
    <!-- 5-Step KYC Stepper -->
    <div class="card-ui p-3 mb-4">
        <div class="kyc-stepper">
            <div class="step-item active"><div class="step-circle">1</div><div class="step-label">Biodata &amp; Program</div></div>
            <div class="step-item"><div class="step-circle">2</div><div class="step-label">Upload KTP &amp; Cek AI</div></div>
            <div class="step-item"><div class="step-circle">3</div><div class="step-label">AI OCR &amp; Validasi</div></div>
            <div class="step-item"><div class="step-circle">4</div><div class="step-label">Selfie &amp; Face Match</div></div>
            <div class="step-item"><div class="step-circle">5</div><div class="step-label">Status Persetujuan</div></div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card-ui p-4">
                <h5 class="fw-bold mb-1">Langkah 1: Melengkapi Biodata Peserta (Jalur Connector A)</h5>
                <p class="text-muted small mb-4">Data yang Anda masukkan akan divalidasi kesesuaiannya terhadap hasil pembacaan AI OCR KTP.</p>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIK (16 Digit Sesuai KTP)*</label>
                            <input type="text" name="nik" maxlength="16" class="form-control" value="<?= e($peserta['nik'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap Sesuai KTP*</label>
                            <input type="text" name="nama_lengkap" class="form-control" value="<?= e($peserta['nama_lengkap'] ?? $_SESSION['nama_user']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tempat Lahir*</label>
                            <input type="text" name="tempat_lahir" class="form-control" value="<?= e($peserta['tempat_lahir'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Lahir*</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($peserta['tanggal_lahir'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jenis Kelamin*</label>
                            <select name="jenis_kelamin" class="form-select">
                                <option value="Laki-laki" <?= ($peserta['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= ($peserta['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pendidikan Terakhir</label>
                            <input type="text" name="pendidikan_terakhir" class="form-control" value="<?= e($peserta['pendidikan_terakhir'] ?? '') ?>" placeholder="SMA/SMK / D3 / S1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor WhatsApp Aktif</label>
                            <input type="text" name="no_hp" class="form-control" value="<?= e($peserta['no_hp'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Lengkap Sesuai KTP*</label>
                            <textarea name="alamat_ktp" class="form-control" rows="2" required><?= e($peserta['alamat_ktp'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan &amp; Lanjut Upload KTP →</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card-ui p-3 mb-3">
                <span class="badge bg-primary-subtle text-primary mb-2">ATURAN VALIDASI DATA</span>
                <ul class="small text-muted ps-3 mb-0">
                    <li>Gunakan ejaan nama persis KTP</li>
                    <li>NIK wajib tepat 16 digit angka</li>
                    <li>Data tersimpan terisolasi di tenant <?= e($_SESSION['tenant_nama'] ?? '') ?></li>
                </ul>
            </div>

            <?php if ($revisiMsg !== ''): ?>
            <div class="p-3 rounded-3 border border-warning bg-warning-subtle">
                <span class="badge bg-warning text-dark mb-2">PERBAIKAN JALUR CONNECTOR A</span>
                <p class="small mb-0"><?= e($revisiMsg) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>