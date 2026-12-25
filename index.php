<?php
require_once __DIR__ . '/config/database.php';

$q    = trim($_GET['q'] ?? '');
$kota = trim($_GET['kota'] ?? '');

// Ambil daftar kota untuk dropdown filter
$kotaList = $pdo->query("SELECT DISTINCT kota FROM tenants WHERE status_paket = 'aktif' ORDER BY kota ASC")->fetchAll(PDO::FETCH_COLUMN);

// Query tenant dengan filter pencarian
$sql = "SELECT t.*,
        (SELECT COUNT(*) FROM programs p WHERE p.tenant_id = t.id AND p.status = 'buka') AS jml_program
        FROM tenants t
        WHERE t.status_paket = 'aktif'";
$params = [];

if ($q !== '') {
    $sql .= " AND (t.nama_lpk LIKE ? OR t.bidang_keahlian LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($kota !== '') {
    $sql .= " AND t.kota = ?";
    $params[] = $kota;
}
$sql .= " ORDER BY t.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tenants = $stmt->fetchAll();

// Warna header kartu bergantian agar sesuai mockup
$headerColors = ['#1D4ED8', '#0D9488', '#4F46E5'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LPK-Hub Multi-Tenant | Pilih Lembaga Pelatihan Kerja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; color: #0F172A; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 14px; background: #fff; overflow: hidden; transition: transform .2s; }
        .card-ui:hover { transform: translateY(-4px); box-shadow: 0 12px 24px rgba(15,23,42,.08); }
        .badge-valid { background-color: #DCFCE7; color: #15803D; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white border-bottom py-2 sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <span class="badge bg-primary p-2 rounded-3">LPK</span> LPK-Hub Multi-Tenant
        </a>
        <div class="d-flex gap-2">
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'peserta'): ?>
                <a href="peserta/biodata.php" class="btn btn-primary btn-sm fw-semibold">Lanjut Biodata</a>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
            <?php else: ?>
                <a href="index.php" class="btn btn-light btn-sm fw-semibold text-primary">Beranda</a>
                <a href="admin/index.php" class="btn btn-primary btn-sm">Login Admin LPK</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container my-4">
    <!-- Hero Banner -->
    <div class="p-5 rounded-4 text-white mb-4" style="background: linear-gradient(135deg, #1E3A8A 0%, #1D4ED8 100%);">
        <span class="badge bg-dark bg-opacity-50 text-info mb-3 px-3 py-2 rounded-pill">PLATFORM SAAS LPK MULTI-TENANT • AI KYC</span>
        <h1 class="fw-bold mb-2">Temukan Lembaga Pelatihan Kerja (LPK) &amp; Daftar Mandiri</h1>
        <p class="lead mb-4 opacity-90" style="max-width: 720px;">
            Satu portal terintegrasi dengan isolasi data tiap LPK, verifikasi keaslian KTP otomatis, ekstraksi AI OCR, dan pencocokan wajah selfie sebelum persetujuan admin lembaga.
        </p>
        <a href="#daftar-lpk" class="btn btn-info text-dark fw-semibold px-4">Jelajahi Daftar LPK</a>
    </div>

    <!-- Filter Pencarian -->
    <form method="GET" class="bg-white p-3 rounded-3 border mb-4 shadow-sm">
        <div class="row g-2">
            <div class="col-md-6">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama LPK atau keahlian (contoh: Web, Otomotif, Desain)...">
            </div>
            <div class="col-md-4">
                <select name="kota" class="form-select">
                    <option value="">Lokasi: Semua Wilayah</option>
                    <?php foreach ($kotaList as $k): ?>
                        <option value="<?= e($k) ?>" <?= $kota === $k ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-search me-1"></i>Cari</button>
            </div>
        </div>
    </form>

    <!-- Daftar Kartu Tenant LPK -->
    <div id="daftar-lpk" class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Pilih Lembaga Pelatihan Kerja (Tenant LPK Aktif)</h5>
        <small class="text-muted">Menampilkan <?= count($tenants) ?> tenant aktif terverifikasi</small>
    </div>

    <div class="row g-4">
        <?php foreach ($tenants as $idx => $t): ?>
            <?php $bg = $headerColors[$idx % count($headerColors)]; ?>
            <div class="col-md-4">
                <div class="card-ui h-100 d-flex flex-column">
                    <div class="p-3 text-white" style="background: <?= $bg ?>;">
                        <h5 class="fw-bold mb-0"><?= e($t['nama_lpk']) ?></h5>
                        <small><i class="bi bi-geo-alt me-1"></i><?= e($t['kota']) ?></small>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <span class="badge bg-primary-subtle text-primary mb-2 align-self-start">
                            Akreditasi <?= e($t['akreditasi']) ?> • <?= (int)$t['jml_program'] ?> Program Buka
                        </span>
                        <span class="badge badge-valid mb-3 align-self-start">Tenant Aktif • <?= e($t['kode_tenant']) ?></span>
                        <p class="small text-muted mb-3"><strong>Bidang:</strong> <?= e($t['bidang_keahlian']) ?></p>
                        <p class="small text-success fw-semibold mb-3"><i class="bi bi-check-circle me-1"></i>Pendaftaran AI KYC (KTP + Selfie)</p>
                        <a href="pilih_program.php?tenant=<?= e($t['slug']) ?>" class="btn text-white w-100 fw-semibold mt-auto" style="background: <?= $bg ?>;">
                            Pilih LPK ini
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($tenants)): ?>
            <div class="col-12">
                <div class="alert alert-warning text-center">Tidak ada LPK yang sesuai dengan pencarian Anda.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>