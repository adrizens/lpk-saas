<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];

// Profil LPK
$stmtT = $pdo->prepare("SELECT * FROM tenants WHERE id = ? LIMIT 1");
$stmtT->execute([$tenantId]);
$lpk = $stmtT->fetch();

// Daftar program untuk dropdown
$stmtP = $pdo->prepare("SELECT * FROM programs WHERE tenant_id = ? ORDER BY id DESC");
$stmtP->execute([$tenantId]);
$programs = $stmtP->fetchAll();

$progId = (int)($_GET['program_id'] ?? ($programs[0]['id'] ?? 0));
$progAktif = null;
foreach ($programs as $p) {
    if ((int)$p['id'] === $progId) { $progAktif = $p; break; }
}

$tools = $modules = $pesertaList = $presensiList = [];
if ($progAktif) {
    $qT = $pdo->prepare("SELECT * FROM program_tools WHERE tenant_id = ? AND program_id = ?");
    $qT->execute([$tenantId, $progId]);
    $tools = $qT->fetchAll();

    $qM = $pdo->prepare("SELECT * FROM program_modules WHERE tenant_id = ? AND program_id = ?");
    $qM->execute([$tenantId, $progId]);
    $modules = $qM->fetchAll();

    $qE = $pdo->prepare("
        SELECT p.*, e.kode_registrasi,
               (SELECT k.file_ktp_path FROM verifikasi_kyc k WHERE k.peserta_id = p.id ORDER BY k.id DESC LIMIT 1) AS file_ktp
        FROM enrollments e
        JOIN peserta p ON e.peserta_id = p.id
        WHERE e.tenant_id = ? AND e.program_id = ? AND e.status_persetujuan = 'disetujui'
        ORDER BY p.nama_lengkap ASC
    ");
    $qE->execute([$tenantId, $progId]);
    $pesertaList = $qE->fetchAll();

    $qPr = $pdo->prepare("
        SELECT ps.*, p.nama_lengkap
        FROM presensi ps
        JOIN peserta p ON ps.peserta_id = p.id
        WHERE ps.tenant_id = ? AND ps.program_id = ?
        ORDER BY ps.tanggal ASC, ps.waktu_absen ASC
    ");
    $qPr->execute([$tenantId, $progId]);
    $presensiList = $qPr->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Dinas Otomatis | <?= e($lpk['nama_lpk']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .a4-page { background: #fff; border: 1px solid #CBD5E1; padding: 36px; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(0,0,0,.06); }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .a4-page { border: none; box-shadow: none; padding: 12px; page-break-after: always; }
        }
    </style>
</head>
<body>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <div>
            <a href="verifikasi_kyc.php" class="btn btn-outline-secondary btn-sm mb-2">← Kembali Dashboard Admin</a>
            <h4 class="fw-bold mb-0">Generator Laporan Dinas Otomatis (7 Komponen Wajib)</h4>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <form method="GET" class="d-flex gap-2">
                <select name="program_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($programs as $pr): ?>
                        <option value="<?= (int)$pr['id'] ?>" <?= (int)$pr['id'] === $progId ? 'selected' : '' ?>>
                            <?= e($pr['nama_program']) ?> (<?= e($pr['gelombang']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">🖨 Cetak / Save as PDF</button>
        </div>
    </div>

    <?php if ($progAktif): ?>
    <!-- 1. COVER LAPORAN -->
    <div class="a4-page text-center">
        <div class="bg-dark text-white py-3 fw-bold mb-5 rounded">LAPORAN PELAKSANAAN PELATIHAN KERJA</div>
        <div class="text-muted small fw-semibold mb-1">PROGRAM PELATIHAN</div>
        <h2 class="fw-bold text-primary mb-2"><?= e(strtoupper($progAktif['nama_program'])) ?></h2>
        <h5 class="fw-semibold mb-5"><?= e(strtoupper($progAktif['gelombang'])) ?> • TAHUN <?= date('Y') ?></h5>
        <hr class="mx-auto my-5" style="width: 50%; border: 2px solid #0D9488; opacity: 1;">
        <h4 class="fw-bold mb-1"><?= e(strtoupper($lpk['nama_lpk'])) ?></h4>
        <p class="text-muted">No. Izin: <?= e($lpk['no_izin_lpk']) ?> • Akreditasi <?= e($lpk['akreditasi']) ?><br><?= e($lpk['alamat_lengkap']) ?></p>
    </div>

    <!-- 2. PROFIL LPK, 3. ALAT PELATIHAN, 4. BAHAN AJAR -->
    <div class="a4-page">
        <h5 class="fw-bold border-bottom pb-2 mb-3">A. Biodata / Profil LPK</h5>
        <table class="table table-sm table-bordered small mb-4">
            <tr><th width="30%">Nama LPK</th><td><?= e($lpk['nama_lpk']) ?></td></tr>
            <tr><th>Nomor Izin LPK</th><td><?= e($lpk['no_izin_lpk']) ?></td></tr>
            <tr><th>Akreditasi</th><td><?= e($lpk['akreditasi']) ?></td></tr>
            <tr><th>Nama Pimpinan</th><td><?= e($lpk['nama_pimpinan']) ?></td></tr>
            <tr><th>Alamat Lengkap</th><td><?= e($lpk['alamat_lengkap']) ?></td></tr>
        </table>

        <h5 class="fw-bold border-bottom pb-2 mb-3">B. Data Alat Pelatihan</h5>
        <table class="table table-sm table-bordered small mb-4">
            <thead class="table-light"><tr><th>No</th><th>Nama Alat</th><th>Jumlah</th><th>Kondisi</th><th>Ruang</th></tr></thead>
            <tbody>
                <?php foreach ($tools as $i => $t): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($t['nama_alat']) ?></td><td><?= (int)$t['jumlah'] ?> <?= e($t['satuan']) ?></td><td><?= e($t['kondisi']) ?></td><td><?= e($t['lokasi_ruang']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($tools)): ?><tr><td colspan="5" class="text-center text-muted">Belum ada data alat pelatihan.</td></tr><?php endif; ?>
            </tbody>
        </table>

        <h5 class="fw-bold border-bottom pb-2 mb-3">C. Bahan Ajar / Modul Pelatihan</h5>
        <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light"><tr><th>No</th><th>Judul Modul</th><th>Ringkasan Silabus</th></tr></thead>
            <tbody>
                <?php foreach ($modules as $i => $m): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($m['judul_modul']) ?></td><td><?= e($m['ringkasan_silabus']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($modules)): ?><tr><td colspan="3" class="text-center text-muted">Belum ada data bahan ajar.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 5. DAFTAR PESERTA, 6. LAMPIRAN KTP, 7. REKAP KEHADIRAN -->
    <div class="a4-page">
        <h5 class="fw-bold border-bottom pb-2 mb-3">D. Daftar Peserta Didik</h5>
        <table class="table table-sm table-bordered small mb-4">
            <thead class="table-light"><tr><th>No</th><th>ID Peserta</th><th>NIK</th><th>Nama Lengkap</th><th>No. HP</th></tr></thead>
            <tbody>
                <?php foreach ($pesertaList as $i => $ps): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($ps['id_peserta_kode']) ?></td><td><?= e($ps['nik']) ?></td><td><?= e($ps['nama_lengkap']) ?></td><td><?= e($ps['no_hp']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($pesertaList)): ?><tr><td colspan="5" class="text-center text-muted">Belum ada peserta terdaftar.</td></tr><?php endif; ?>
            </tbody>
        </table>

        <h5 class="fw-bold border-bottom pb-2 mb-3">E. Lampiran Foto KTP Peserta (dari AI KYC)</h5>
        <div class="row g-3 mb-4">
            <?php foreach ($pesertaList as $ps): ?>
                <div class="col-6 col-md-4 text-center">
                    <?php if (!empty($ps['file_ktp'])): ?>
                        <img src="../<?= e($ps['file_ktp']) ?>" class="img-fluid border rounded mb-1" style="max-height:110px;width:100%;object-fit:cover;">
                    <?php else: ?>
                        <div class="border rounded bg-light p-3 small text-muted mb-1">Tidak ada foto KTP</div>
                    <?php endif; ?>
                    <div class="small fw-semibold"><?= e($ps['nama_lengkap']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <h5 class="fw-bold border-bottom pb-2 mb-3">F. Rekap Daftar Hadir Selama Masa Pelatihan</h5>
        <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light"><tr><th>Tanggal</th><th>Peserta</th><th>Waktu</th><th>Jenis</th><th>Jarak GPS</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($presensiList as $pr): ?>
                <tr><td><?= e($pr['tanggal']) ?></td><td><?= e($pr['nama_lengkap']) ?></td><td><?= e(substr($pr['waktu_absen'], 0, 5)) ?></td><td><?= e($pr['jenis_presensi']) ?></td><td><?= (int)$pr['jarak_meter'] ?>m</td><td><?= e(ucfirst($pr['status_hadir'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($presensiList)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada rekaman presensi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

</body>
</html>