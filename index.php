<?php
session_start();

// Data Simulasi Multi-Tenant LPK
$tenants = [
    'lpk-maju' => [
        'nama' => 'LPK Maju Bersama Surakarta',
        'kota' => 'Surakarta',
        'bidang' => 'Teknologi Informasi & Desain Grafis',
        'program' => ['Web Development Dasar', 'Desain UI/UX', 'Administrasi Perkantoran']
    ],
    'lpk-nusantara' => [
        'nama' => 'LPK Bahasa Nusantara',
        'kota' => 'Yogyakarta',
        'bidang' => 'Bahasa Asing & Persiapan Magang',
        'program' => ['Bahasa Jepang N4', 'Bahasa Korea EPS-TOPIK', 'Hospitality & Perhotelan']
    ],
    'lpk-kreatif' => [
        'nama' => 'LPK Karya Mandiri',
        'kota' => 'Semarang',
        'bidang' => 'Tata Busana & Kuliner',
        'program' => ['Menjahit Dasar (Remaja/Dewasa)', 'Kelas Komputer Anak & Remaja', 'Tata Boga']
    ]
];

if (!isset($_SESSION['tenants'])) {
    $_SESSION['tenants'] = $tenants;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LPK-Hub SaaS | Platform Multi-Tenant & Verifikasi AI OCR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fb; font-family: 'Segoe UI', sans-serif; }
        .hero-section { background: linear-gradient(135deg, #0d6efd 0%, #0a4275 100%); color: white; padding: 60px 0; }
        .card-tenant { border: none; border-radius: 14px; transition: transform 0.2s, box-shadow 0.2s; }
        .card-tenant:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-shield-check text-info me-2"></i>LPK-Hub <span class="badge bg-info text-dark fs-6">SaaS + AI OCR</span></a>
        <div class="d-flex gap-2">
            <a href="lpk/index.php?tenant=lpk-maju" class="btn btn-outline-light btn-sm"><i class="bi bi-building me-1"></i>Demo Admin LPK</a>
            <a href="admin/index.php" class="btn btn-info btn-sm fw-semibold"><i class="bi bi-speedometer2 me-1"></i>Demo Super Admin</a>
        </div>
    </div>
</nav>

<section class="hero-section text-center">
    <div class="container">
        <span class="badge bg-warning text-dark mb-3 px-3 py-2 rounded-pill fw-semibold">Prototype UI/UX • PHP Native + AI OCR</span>
        <h1 class="display-5 fw-bold mb-3">Sistem Informasi LPK Multi-Tenant</h1>
        <p class="lead mb-4 mx-auto" style="max-width: 720px;">
            Satu platform untuk banyak Lembaga Pelatihan Kerja dengan isolasi data otomatis dan verifikasi dokumen identitas peserta (KTP-el, KIA, KK) berbasis AI OCR.
        </p>
    </div>
</section>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pilih Lembaga Pelatihan Kerja (Tenant)</h4>
            <p class="text-muted mb-0">Setiap LPK memiliki formulir pendaftaran, aturan dokumen lintas usia, dan dashboard terisolasi.</p>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($_SESSION['tenants'] as $slug => $lpk): ?>
        <div class="col-md-4">
            <div class="card card-tenant h-100 shadow-sm p-3">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary-subtle text-primary"><i class="bi bi-geo-alt me-1"></i><?= $lpk['kota'] ?></span>
                        <span class="badge bg-success-subtle text-success">Tenant Aktif</span>
                    </div>
                    <h5 class="card-title fw-bold mt-2"><?= $lpk['nama'] ?></h5>
                    <p class="text-muted small mb-3"><?= $lpk['bidang'] ?></p>
                    <div class="mb-4">
                        <small class="fw-semibold text-secondary d-block mb-1">Program Tersedia:</small>
                        <?php foreach ($lpk['program'] as $prog): ?>
                            <span class="badge bg-light text-dark border mb-1"><?= $prog ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-auto d-grid gap-2">
                        <a href="register_kyc.php?tenant=<?= $slug ?>" class="btn btn-primary fw-semibold">
                            <i class="bi bi-person-plus me-1"></i>Daftar Peserta (AI KYC)
                        </a>
                        <a href="lpk/index.php?tenant=<?= $slug ?>" class="btn btn-outline-secondary btn-sm">
                            Masuk Dashboard Admin LPK
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>