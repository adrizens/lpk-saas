<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    header('Location: index.php');
    exit;
}

$tenantId = (int)$_SESSION['tenant_id'];
$notif = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_program') {
        $stmt = $pdo->prepare("INSERT INTO programs (tenant_id, nama_program, gelombang, durasi_minggu, metode, kuota_peserta, status) VALUES (?, ?, ?, ?, ?, ?, 'buka')");
        $stmt->execute([$tenantId, trim($_POST['nama_program']), trim($_POST['gelombang']), (int)$_POST['durasi_minggu'], $_POST['metode'], (int)$_POST['kuota_peserta']]);
        $notif = 'Program pelatihan berhasil ditambahkan.';
    } elseif ($aksi === 'tambah_alat') {
        $stmt = $pdo->prepare("INSERT INTO program_tools (tenant_id, program_id, nama_alat, jumlah, satuan, kondisi, lokasi_ruang) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tenantId, (int)$_POST['program_id'], trim($_POST['nama_alat']), (int)$_POST['jumlah'], trim($_POST['satuan']), $_POST['kondisi'], trim($_POST['lokasi_ruang'])]);
        $notif = 'Data alat pelatihan berhasil disimpan untuk Laporan Dinas.';
    } elseif ($aksi === 'tambah_modul') {
        $stmt = $pdo->prepare("INSERT INTO program_modules (tenant_id, program_id, judul_modul, ringkasan_silabus) VALUES (?, ?, ?, ?)");
        $stmt->execute([$tenantId, (int)$_POST['program_id'], trim($_POST['judul_modul']), trim($_POST['ringkasan_silabus'])]);
        $notif = 'Bahan ajar / modul pelatihan berhasil disimpan.';
    } elseif ($aksi === 'tambah_jadwal') {
        $stmt = $pdo->prepare("INSERT INTO program_schedules (tenant_id, program_id, pertemuan_ke, tanggal, jam_mulai, jam_selesai, materi, nama_instruktur, ruang_kelas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tenantId, (int)$_POST['program_id'], (int)$_POST['pertemuan_ke'], $_POST['tanggal'], $_POST['jam_mulai'], $_POST['jam_selesai'], trim($_POST['materi']), trim($_POST['nama_instruktur']), trim($_POST['ruang_kelas'])]);
        $notif = 'Jadwal pertemuan berhasil ditambahkan.';
    }
}

$programs = $pdo->prepare("SELECT * FROM programs WHERE tenant_id = ? ORDER BY id DESC");
$programs->execute([$tenantId]);
$listProg = $programs->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Program, Alat &amp; Modul | <?= e($_SESSION['tenant_nama']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }</style>
</head>
<body>
<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="verifikasi_kyc.php" class="btn btn-outline-secondary btn-sm mb-1">← Kembali Dashboard Admin</a>
            <h4 class="fw-bold mb-0">Kelola Master Program, Jadwal, Alat &amp; Modul</h4>
        </div>
        <a href="laporan_dinas.php" class="btn btn-primary btn-sm">Lihat Laporan Dinas →</a>
    </div>

    <?php if ($notif): ?><div class="alert alert-success py-2 small"><?= e($notif) ?></div><?php endif; ?>

    <div class="row g-4">
        <!-- Tambah Program -->
        <div class="col-md-6">
            <div class="card p-3">
                <h6 class="fw-bold">1. Tambah Program Pelatihan</h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="tambah_program">
                    <div class="col-12"><input type="text" name="nama_program" class="form-control form-control-sm" placeholder="Nama Program (mis. Digital Marketing)" required></div>
                    <div class="col-6"><input type="text" name="gelombang" class="form-control form-control-sm" placeholder="Gelombang IV" required></div>
                    <div class="col-3"><input type="number" name="durasi_minggu" class="form-control form-control-sm" value="8" min="1" required></div>
                    <div class="col-3"><input type="number" name="kuota_peserta" class="form-control form-control-sm" value="30" min="1" required></div>
                    <div class="col-8">
                        <select name="metode" class="form-select form-select-sm">
                            <option value="Tatap Muka">Tatap Muka</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                    <div class="col-4 d-grid"><button class="btn btn-primary btn-sm">Simpan</button></div>
                </form>
            </div>
        </div>

        <!-- Tambah Jadwal -->
        <div class="col-md-6">
            <div class="card p-3">
                <h6 class="fw-bold">2. Tambah Jadwal Pertemuan</h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="tambah_jadwal">
                    <div class="col-8">
                        <select name="program_id" class="form-select form-select-sm" required>
                            <?php foreach ($listProg as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nama_program']) ?> (<?= e($p['gelombang']) ?>)</option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4"><input type="number" name="pertemuan_ke" class="form-control form-control-sm" placeholder="Ke-" value="1" required></div>
                    <div class="col-4"><input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-4"><input type="time" name="jam_mulai" class="form-control form-control-sm" value="08:30" required></div>
                    <div class="col-4"><input type="time" name="jam_selesai" class="form-control form-control-sm" value="12:00" required></div>
                    <div class="col-6"><input type="text" name="materi" class="form-control form-control-sm" placeholder="Materi Pertemuan" required></div>
                    <div class="col-3"><input type="text" name="nama_instruktur" class="form-control form-control-sm" placeholder="Instruktur" required></div>
                    <div class="col-3"><input type="text" name="ruang_kelas" class="form-control form-control-sm" placeholder="Ruang" required></div>
                    <div class="col-12 d-grid"><button class="btn btn-success btn-sm">Simpan Jadwal</button></div>
                </form>
            </div>
        </div>

        <!-- Tambah Alat Pelatihan -->
        <div class="col-md-6">
            <div class="card p-3">
                <h6 class="fw-bold">3. Tambah Alat Pelatihan (Laporan Dinas)</h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="tambah_alat">
                    <div class="col-12">
                        <select name="program_id" class="form-select form-select-sm" required>
                            <?php foreach ($listProg as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nama_program']) ?> (<?= e($p['gelombang']) ?>)</option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><input type="text" name="nama_alat" class="form-control form-control-sm" placeholder="Nama Alat" required></div>
                    <div class="col-3"><input type="number" name="jumlah" class="form-control form-control-sm" value="1" min="1" required></div>
                    <div class="col-3"><input type="text" name="satuan" class="form-control form-control-sm" value="Unit" required></div>
                    <div class="col-5">
                        <select name="kondisi" class="form-select form-select-sm">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>
                    <div class="col-4"><input type="text" name="lokasi_ruang" class="form-control form-control-sm" placeholder="Lokasi Ruang"></div>
                    <div class="col-3 d-grid"><button class="btn btn-dark btn-sm">Simpan</button></div>
                </form>
            </div>
        </div>

        <!-- Tambah Modul -->
        <div class="col-md-6">
            <div class="card p-3">
                <h6 class="fw-bold">4. Tambah Bahan Ajar / Modul (Laporan Dinas)</h6>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="aksi" value="tambah_modul">
                    <div class="col-12">
                        <select name="program_id" class="form-select form-select-sm" required>
                            <?php foreach ($listProg as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nama_program']) ?> (<?= e($p['gelombang']) ?>)</option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="judul_modul" class="form-control form-control-sm" placeholder="Judul Modul / Bahan Ajar" required></div>
                    <div class="col-9"><input type="text" name="ringkasan_silabus" class="form-control form-control-sm" placeholder="Ringkasan Silabus" required></div>
                    <div class="col-3 d-grid"><button class="btn btn-info text-dark btn-sm fw-semibold">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>