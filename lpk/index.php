<?php
session_start();

$tenant_id = $_GET['tenant'] ?? 'lpk-maju';
$tenants = $_SESSION['tenants'] ?? [
    'lpk-maju' => ['nama' => 'LPK Maju Bersama Surakarta', 'kota' => 'Surakarta']
];
$current_lpk = $tenants[$tenant_id] ?? reset($tenants);

if (!isset($_SESSION['audit_logs'])) {
    $_SESSION['audit_logs'] = [
        ['waktu' => '2026-12-07 09:20', 'tenant' => 'lpk-maju', 'admin' => 'Admin LPK Maju', 'aksi' => 'Menyetujui peserta REG-001 (Budi Santoso) - Status OCR Terverifikasi']
    ];
}

if (isset($_POST['aksi_verifikasi'])) {
    $id_peserta = $_POST['id_peserta'];
    $keputusan = $_POST['keputusan'];

    foreach ($_SESSION['peserta'] as &$p) {
        if ($p['id'] === $id_peserta && $p['tenant'] === $tenant_id) {
            $p['status_admin'] = $keputusan;
            $_SESSION['audit_logs'][] = [
                'waktu' => date('Y-m-d H:i'),
                'tenant' => $tenant_id,
                'admin' => 'Admin ' . $current_lpk['nama'],
                'aksi' => "Mengubah status {$p['id']} ({$p['nama']}) menjadi '{$keputusan}'"
            ];
            break;
        }
    }
    unset($p);
}

$data_tenant = array_filter($_SESSION['peserta'] ?? [], fn($item) => $item['tenant'] === $tenant_id);
$log_tenant = array_filter($_SESSION['audit_logs'], fn($log) => $log['tenant'] === $tenant_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin LPK | <?= $current_lpk['nama'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <span class="navbar-brand fw-bold"><i class="bi bi-building-lock me-2"></i><?= $current_lpk['nama'] ?></span>
        <div class="d-flex gap-2">
            <a href="../register_kyc.php?tenant=<?= $tenant_id ?>" class="btn btn-light btn-sm fw-semibold">+ Form Peserta</a>
            <a href="../admin/index.php" class="btn btn-outline-light btn-sm">Super Admin</a>
            <a href="../index.php" class="btn btn-dark btn-sm">Ganti Tenant LPK</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="alert alert-info d-flex align-items-center justify-content-between py-2">
        <span><i class="bi bi-shield-lock-fill me-2"></i><strong>Isolasi Data Aktif:</strong> Anda hanya melihat data pendaftar milik <u><?= $current_lpk['nama'] ?></u>.</span>
        <span class="badge bg-primary">Tenant ID: <?= $tenant_id ?></span>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Daftar Pendaftar & Hasil Verifikasi Bertingkat (AI OCR)</h5>
            <span class="text-muted small">Total Peserta Tenant: <?= count($data_tenant) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nama & NIK</th>
                        <th>Usia & Dokumen</th>
                        <th>Program</th>
                        <th>Status Sistem (AI)</th>
                        <th>Keputusan Admin</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data_tenant)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada pendaftar pada tenant LPK ini. Silakan uji pendaftaran melalui tombol "+ Form Peserta".</td></tr>
                    <?php else: ?>
                        <?php foreach ($data_tenant as $row): ?>
                        <tr>
                            <td class="fw-bold"><?= $row['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($row['nama']) ?></div>
                                <small class="text-muted">NIK: <?= htmlspecialchars($row['nik']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark"><?= $row['kategori_usia'] ?></span><br>
                                <small class="text-muted"><?= $row['jenis_dokumen'] ?></small>
                            </td>
                            <td><?= $row['program'] ?></td>
                            <td>
                                <?php
                                    $cls = 'bg-success';
                                    if ($row['status_sistem'] === 'Perlu Diperiksa') $cls = 'bg-warning text-dark';
                                    if ($row['status_sistem'] === 'Perlu Perbaikan') $cls = 'bg-danger';
                                ?>
                                <span class="badge <?= $cls ?>"><?= $row['status_sistem'] ?> (<?= $row['skor_cocok'] ?>%)</span>
                                <div class="small text-muted mt-1" style="max-width: 230px;"><?= $row['catatan'] ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $row['status_admin'] === 'Disetujui' ? 'bg-primary' : ($row['status_admin'] === 'Ditolak' ? 'bg-dark' : 'bg-light text-dark border') ?>">
                                    <?= $row['status_admin'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="id_peserta" value="<?= $row['id'] ?>">
                                    <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.keputusan.value='Disetujui'" class="btn btn-success btn-sm" title="Setujui"><i class="bi bi-check-lg"></i></button>
                                    <button type="submit" name="aksi_verifikasi" value="1" onclick="this.form.keputusan.value='Ditolak'" class="btn btn-danger btn-sm" title="Tolak / Minta Perbaikan"><i class="bi bi-x-lg"></i></button>
                                    <input type="hidden" name="keputusan" value="">
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat & Audit Log Verifikasi (Transparansi Admin)</h6>
        </div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
                <?php foreach (array_reverse($log_tenant) as $log): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span><strong><?= $log['admin'] ?>:</strong> <?= $log['aksi'] ?></span>
                        <small class="text-muted"><?= $log['waktu'] ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

</body>
</html>