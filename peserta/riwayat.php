<?php
require_once __DIR__ . '/../config/database.php';
requirePesertaLogin();

$userId = (int)$_SESSION['user_id'];
$q      = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

// Ambil seluruh riwayat program peserta berdasarkan user_id (lintas tenant LPK)
$sql = "
    SELECT e.*, pr.nama_program, pr.gelombang, pr.durasi_minggu, pr.tgl_mulai, pr.tgl_selesai,
           t.nama_lpk, t.kota,
           (SELECT COUNT(*) FROM presensi ps WHERE ps.peserta_id = e.peserta_id AND ps.program_id = e.program_id AND ps.status_hadir = 'hadir' AND ps.jenis_presensi = 'masuk') AS jml_hadir,
           (SELECT COUNT(*) FROM program_schedules sc WHERE sc.program_id = e.program_id) AS jml_sesi
    FROM enrollments e
    JOIN peserta p ON e.peserta_id = p.id
    JOIN programs pr ON e.program_id = pr.id
    JOIN tenants t ON e.tenant_id = t.id
    WHERE p.user_id = ?
";
$params = [$userId];

if ($q !== '') {
    $sql .= " AND (pr.nama_program LIKE ? OR t.nama_lpk LIKE ?)";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}
if ($status !== '') {
    $sql .= " AND e.status_pelatihan = ?";
    $params[] = $status;
}
$sql .= " ORDER BY e.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pelatihan &amp; Sertifikat | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .badge-valid { background-color: #DCFCE7; color: #15803D; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white border-bottom py-2">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</a>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">Dashboard</a>
            <a href="presensi.php" class="btn btn-outline-primary btn-sm">Presensi Face ID</a>
            <a href="riwayat.php" class="btn btn-primary btn-sm">Riwayat &amp; Sertifikat</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <h4 class="fw-bold mb-1">Riwayat Program Pelatihan &amp; Unduh Sertifikat</h4>
    <p class="text-muted small mb-3">Daftar seluruh program pelatihan yang pernah dan sedang Anda ikuti lintas tenant LPK.</p>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama program atau nama LPK...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Status: Semua</option>
                <option value="terdaftar" <?= $status === 'terdaftar' ? 'selected' : '' ?>>Terdaftar</option>
                <option value="berjalan" <?= $status === 'berjalan' ? 'selected' : '' ?>>Berjalan</option>
                <option value="lulus" <?= $status === 'lulus' ? 'selected' : '' ?>>Lulus</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Filter</button>
        </div>
    </form>

    <div class="card-ui p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>PROGRAM PELATIHAN</th>
                        <th>PENYELENGGARA &amp; LOKASI</th>
                        <th>KEHADIRAN</th>
                        <th>STATUS</th>
                        <th>SERTIFIKAT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayat)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat pelatihan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayat as $r): ?>
                            <?php
                                $sesi = max(1, (int)$r['jml_sesi']);
                                $pct  = round(((int)$r['jml_hadir'] / $sesi) * 100);
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($r['nama_program']) ?></strong><br>
                                    <span class="text-muted"><?= e($r['gelombang']) ?> • <?= (int)$r['durasi_minggu'] ?> Minggu</span>
                                </td>
                                <td>
                                    <strong><?= e($r['nama_lpk']) ?></strong><br>
                                    <span class="text-muted"><?= e($r['kota']) ?></span>
                                </td>
                                <td class="fw-bold"><?= $pct ?>%</td>
                                <td>
                                    <?php if ($r['status_pelatihan'] === 'lulus'): ?>
                                        <span class="badge badge-valid">Lulus</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary"><?= e(ucfirst($r['status_pelatihan'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($r['status_sertifikat'] === 'terbit' && !empty($r['file_sertifikat_path'])): ?>
                                        <a href="../<?= e($r['file_sertifikat_path']) ?>" download class="btn btn-success btn-sm fw-semibold">⬇ Download PDF</a>
                                        <div class="text-muted" style="font-size:11px;">NO: <?= e($r['nomor_sertifikat']) ?></div>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border py-2 px-3">Belum Tersedia</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>