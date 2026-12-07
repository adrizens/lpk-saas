<?php
session_start();
$tenants = $_SESSION['tenants'] ?? [];
$peserta = $_SESSION['peserta'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Super Admin | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <span class="navbar-brand fw-bold"><i class="bi bi-grid-1x2-fill text-info me-2"></i>Super Admin • Monitoring Lintas LPK</span>
        <a href="../index.php" class="btn btn-outline-light btn-sm">Kembali ke Beranda</a>
    </div>
</nav>

<div class="container my-4">
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <small class="text-muted">Total Tenant LPK Aktif</small>
                <h3 class="fw-bold mb-0 text-primary"><?= count($tenants) ?> Lembaga</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <small class="text-muted">Total Peserta Seluruh LPK</small>
                <h3 class="fw-bold mb-0 text-success"><?= count($peserta) ?> Peserta</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <small class="text-muted">Engine AI OCR Aktif</small>
                <h5 class="fw-bold mb-0 text-dark mt-1">Tesseract / PaddleOCR (Open-Source)</h5>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Statistik Verifikasi per Tenant LPK</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama LPK</th>
                        <th>Kota</th>
                        <th>Jumlah Peserta</th>
                        <th>Status Paket</th>
                        <th>Akses Dashboard</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $slug => $t): 
                        $jml = count(array_filter($peserta, fn($p) => $p['tenant'] === $slug));
                    ?>
                    <tr>
                        <td class="fw-bold"><?= $t['nama'] ?></td>
                        <td><?= $t['kota'] ?></td>
                        <td><span class="badge bg-primary"><?= $jml ?> Peserta</span></td>
                        <td><span class="badge bg-success">Aktif (Hemat Biaya)</span></td>
                        <td><a href="../lpk/index.php?tenant=<?= $slug ?>" class="btn btn-sm btn-outline-primary">Buka Tenant</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>