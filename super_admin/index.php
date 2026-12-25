<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: ../admin/index.php');
    exit;
}

$totalTenant  = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
$totalPeserta = (int)$pdo->query("SELECT COUNT(*) FROM peserta")->fetchColumn();
$totalKyc     = (int)$pdo->query("SELECT COUNT(*) FROM verifikasi_kyc")->fetchColumn();
$tenants      = $pdo->query("
    SELECT t.*, (SELECT COUNT(*) FROM peserta p WHERE p.tenant_id = t.id) AS jml_peserta
    FROM tenants t ORDER BY t.id ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Global | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background: #DCFCE7; color: #15803D; font-weight: 600; }
    </style>
</head>
<body>
<nav class="navbar bg-dark text-white py-2">
    <div class="container">
        <span class="navbar-brand text-white fw-bold">LPK-Hub • Super Admin Global</span>
        <a href="../logout.php" class="btn btn-outline-light btn-sm">Keluar</a>
    </div>
</nav>

<div class="container my-4">
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card-ui p-3 border-top border-primary border-4"><small class="text-muted">Total Tenant LPK</small><h3 class="fw-bold mb-0"><?= $totalTenant ?> Lembaga</h3></div></div>
        <div class="col-md-4"><div class="card-ui p-3 border-top border-info border-4"><small class="text-muted">Total Peserta</small><h3 class="fw-bold mb-0"><?= $totalPeserta ?> Orang</h3></div></div>
        <div class="col-md-4"><div class="card-ui p-3 border-top border-success border-4"><small class="text-muted">Total Request AI KYC</small><h3 class="fw-bold mb-0"><?= $totalKyc ?> Request</h3></div></div>
    </div>

    <div class="card-ui p-4">
        <h5 class="fw-bold mb-3">Manajemen Tenant LPK Multi-Tenant</h5>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="table-light"><tr><th>KODE</th><th>NAMA TENANT LPK</th><th>KOTA</th><th>PESERTA</th><th>PAKET</th><th>STATUS</th></tr></thead>
                <tbody>
                    <?php foreach ($tenants as $t): ?>
                    <tr>
                        <td class="fw-bold"><?= e($t['kode_tenant']) ?></td>
                        <td class="fw-bold"><?= e($t['nama_lpk']) ?></td>
                        <td><?= e($t['kota']) ?></td>
                        <td><?= (int)$t['jml_peserta'] ?></td>
                        <td><?= e($t['paket_layanan']) ?></td>
                        <td><span class="badge badge-valid"><?= e(strtoupper($t['status_paket'])) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>