<?php
require_once __DIR__ . '/../config/database.php';
requirePesertaLogin();

$userId   = (int)$_SESSION['user_id'];
$tenantId = (int)($_SESSION['tenant_id'] ?? 0);

// Ambil data peserta aktif
$stmtP = $pdo->prepare("
    SELECT p.*, t.nama_lpk, t.kota, t.kode_tenant
    FROM peserta p
    JOIN tenants t ON p.tenant_id = t.id
    WHERE p.user_id = ? AND p.tenant_id = ?
    LIMIT 1
");
$stmtP->execute([$userId, $tenantId]);
$peserta = $stmtP->fetch();

if (!$peserta) {
    header('Location: biodata.php');
    exit;
}

// Proses edit No. HP & Alamat (NIK & Nama tetap terkunci)
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kontak'])) {
    $noHp   = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat_ktp'] ?? '');
    $upd = $pdo->prepare("UPDATE peserta SET no_hp = ?, alamat_ktp = ? WHERE id = ? AND tenant_id = ?");
    $upd->execute([$noHp, $alamat, $peserta['id'], $tenantId]);
    $peserta['no_hp'] = $noHp;
    $peserta['alamat_ktp'] = $alamat;
    $pesan = 'Nomor WhatsApp dan alamat domisili berhasil diperbarui.';
}

// Program aktif
$stmtE = $pdo->prepare("
    SELECT e.*, pr.nama_program, pr.gelombang
    FROM enrollments e
    JOIN programs pr ON e.program_id = pr.id
    WHERE e.peserta_id = ?
    ORDER BY e.id DESC LIMIT 1
");
$stmtE->execute([$peserta['id']]);
$progAktif = $stmtE->fetch();

// Hitung statistik kehadiran
$totalHadir = 0;
$totalSesi  = 0;
if ($progAktif) {
    $qH = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE peserta_id = ? AND program_id = ? AND status_hadir = 'hadir' AND jenis_presensi = 'masuk'");
    $qH->execute([$peserta['id'], $progAktif['program_id']]);
    $totalHadir = (int)$qH->fetchColumn();

    $qS = $pdo->prepare("SELECT COUNT(*) FROM program_schedules WHERE program_id = ?");
    $qS->execute([$progAktif['program_id']]);
    $totalSesi = max(1, (int)$qS->fetchColumn());
}
$persenHadir = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100) : 0;

// Hitung sertifikat terbit
$qSert = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE peserta_id = ? AND status_sertifikat = 'terbit'");
$qSert->execute([$peserta['id']]);
$jmlSertifikat = (int)$qSert->fetchColumn();

// Masking NIK untuk privasi
$nikMasked = substr($peserta['nik'], 0, 10) . '******';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Peserta | <?= e($peserta['nama_lpk']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; color: #0F172A; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; box-shadow: 0 2px 6px rgba(15,23,42,.04); }
        .badge-valid { background-color: #DCFCE7; color: #15803D; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white border-bottom py-2">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</a>
        <span class="badge rounded-pill tenant-pill px-3 py-2 d-none d-md-inline"><?= e($peserta['nama_lpk']) ?> • Peserta Terdaftar</span>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-primary btn-sm">Dashboard</a>
            <a href="presensi.php" class="btn btn-outline-primary btn-sm">Presensi Face ID</a>
            <a href="riwayat.php" class="btn btn-outline-primary btn-sm">Riwayat &amp; Sertifikat</a>
            <a href="../logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php if ($pesan): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card-ui p-3 border-top border-primary border-4 h-100">
                <small class="text-muted">Program Pelatihan Aktif</small>
                <h5 class="fw-bold mb-0"><?= e($progAktif['nama_program'] ?? 'Belum ada program') ?></h5>
                <small class="text-primary"><?= e($progAktif['gelombang'] ?? '-') ?> • <?= e($peserta['nama_lpk']) ?></small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-ui p-3 border-top border-info border-4 h-100">
                <small class="text-muted">Persentase Kehadiran</small>
                <h5 class="fw-bold mb-0"><?= $persenHadir ?>% (<?= $totalHadir ?> / <?= $totalSesi ?> Sesi)</h5>
                <small class="text-success">Presensi Face ID + Radius GPS</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-ui p-3 border-top border-success border-4 h-100">
                <small class="text-muted">Sertifikat Tersedia</small>
                <h5 class="fw-bold mb-0"><?= $jmlSertifikat ?> Sertifikat Siap Unduh</h5>
                <a href="riwayat.php" class="small text-success text-decoration-none fw-semibold">Lihat di Riwayat →</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kartu Profil -->
        <div class="col-lg-4">
            <div class="card-ui p-4 text-center h-100">
                <?php if (!empty($peserta['foto_profil_path'])): ?>
                    <img src="../<?= e($peserta['foto_profil_path']) ?>" alt="Foto Profil" class="rounded-circle mx-auto mb-3 border border-primary border-3" style="width:110px;height:110px;object-fit:cover;">
                <?php else: ?>
                    <div class="bg-primary-subtle rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3 border border-primary border-3" style="width:110px;height:110px;">
                        <i class="bi bi-person-fill text-primary" style="font-size: 4rem;"></i>
                    </div>
                <?php endif; ?>
                <span class="badge badge-valid mb-2 px-3 py-1">✓ <?= e(strtoupper($peserta['status_kyc_global'])) ?> AI KYC</span>
                <h5 class="fw-bold mb-0"><?= e($peserta['nama_lengkap']) ?></h5>
                <small class="text-muted d-block mb-3">ID Peserta: <?= e($peserta['id_peserta_kode']) ?></small>
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKontak">
                        <i class="bi bi-pencil-square me-1"></i>Edit No. HP &amp; Alamat
                    </button>
                    <a href="status_pendaftaran.php" class="btn btn-light border btn-sm">Lihat Jadwal &amp; Status</a>
                </div>
                <small class="text-muted d-block mt-3">NIK &amp; Nama terkunci sesuai validasi KTP.</small>
            </div>
        </div>

        <!-- Biodata Terkunci -->
        <div class="col-lg-8">
            <div class="card-ui p-4 h-100 d-flex flex-column">
                <h5 class="fw-bold mb-3 border-bottom pb-2">Biodata Profil Peserta (Terkunci Hasil AI KYC)</h5>
                <div class="row g-3 small mb-4">
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">NIK (Masked untuk Privasi)</label>
                        <div class="p-2 bg-light border rounded"><?= e($nikMasked) ?> (Terkunci)</div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">Nama Lengkap Sesuai KTP</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['nama_lengkap']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">Tempat, Tanggal Lahir</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['tempat_lahir']) ?>, <?= e(date('d M Y', strtotime($peserta['tanggal_lahir']))) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">Jenis Kelamin</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['jenis_kelamin']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">Nomor WhatsApp Aktif</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['no_hp'] ?: '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted fw-semibold">Pendidikan Terakhir</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['pendidikan_terakhir'] ?: '-') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="text-muted fw-semibold">Alamat Domisili</label>
                        <div class="p-2 bg-light border rounded"><?= e($peserta['alamat_ktp']) ?></div>
                    </div>
                </div>
                <div class="mt-auto p-3 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#F0FDFA; border:1px solid #0D9488;">
                    <span class="small fw-semibold text-dark">Jangan lupa melakukan presensi harian berbasis Face ID di lokasi LPK.</span>
                    <a href="presensi.php" class="btn text-white btn-sm fw-semibold" style="background:#0D9488;">Absen Face ID Sekarang →</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit No HP & Alamat -->
<div class="modal fade" id="modalKontak" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Nomor WhatsApp &amp; Alamat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="update_kontak" value="1">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor WhatsApp Aktif</label>
                    <input type="text" name="no_hp" class="form-control" value="<?= e($peserta['no_hp']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Domisili</label>
                    <textarea name="alamat_ktp" class="form-control" rows="3" required><?= e($peserta['alamat_ktp']) ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>