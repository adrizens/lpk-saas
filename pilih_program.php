<?php
require_once __DIR__ . '/config/database.php';

$slug = $_GET['tenant'] ?? '';
$stmtT = $pdo->prepare("SELECT * FROM tenants WHERE slug = ? AND status_paket = 'aktif' LIMIT 1");
$stmtT->execute([$slug]);
$tenant = $stmtT->fetch();

if (!$tenant) {
    header('Location: index.php');
    exit;
}

// Ambil program yang buka pada tenant ini
$stmtP = $pdo->prepare("
    SELECT p.*,
    (SELECT COUNT(*) FROM enrollments e WHERE e.program_id = p.id AND e.status_persetujuan = 'disetujui') AS terisi
    FROM programs p
    WHERE p.tenant_id = ? AND p.status = 'buka'
    ORDER BY p.id ASC
");
$stmtP->execute([$tenant['id']]);
$programs = $stmtP->fetchAll();

$error = '';
$activeTab = 'register';

// Proses Registrasi Peserta Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $activeTab = 'register';
    $programId = (int)($_POST['program_id'] ?? 0);
    $nama      = trim($_POST['nama_lengkap'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $noHp      = trim($_POST['no_hp'] ?? '');
    $pass      = $_POST['password'] ?? '';

    if ($programId <= 0 || $nama === '' || $email === '' || strlen($pass) < 6) {
        $error = 'Mohon pilih program, isi data lengkap, dan password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $error = 'Email sudah terdaftar. Silakan gunakan tab Login Peserta.';
            $activeTab = 'login';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO users (tenant_id, nama_lengkap, email, no_hp, password_hash, role) VALUES (?, ?, ?, ?, ?, 'peserta')");
            $ins->execute([$tenant['id'], $nama, $email, $noHp, $hash]);
            $userId = (int)$pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id']      = $userId;
            $_SESSION['nama_user']    = $nama;
            $_SESSION['role']         = 'peserta';
            $_SESSION['tenant_id']    = $tenant['id'];
            $_SESSION['tenant_slug']  = $tenant['slug'];
            $_SESSION['tenant_nama']  = $tenant['nama_lpk'];
            $_SESSION['program_id']   = $programId;

            header('Location: peserta/biodata.php');
            exit;
        }
    }
}

// Proses Login Peserta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $activeTab = 'login';
    $email     = trim($_POST['email'] ?? '');
    $pass      = $_POST['password'] ?? '';
    $programId = (int)($_POST['program_id'] ?? ($programs[0]['id'] ?? 0));

    $stmtU = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'peserta' AND is_active = 1 LIMIT 1");
    $stmtU->execute([$email]);
    $user = $stmtU->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['nama_user']   = $user['nama_lengkap'];
        $_SESSION['role']        = 'peserta';
        $_SESSION['tenant_id']   = $tenant['id'];
        $_SESSION['tenant_slug'] = $tenant['slug'];
        $_SESSION['tenant_nama'] = $tenant['nama_lpk'];
        $_SESSION['program_id']  = $programId;

        // Cek status KYC & persetujuan program peserta di database
        $stmtCek = $pdo->prepare("
            SELECT p.id, p.status_kyc_global,
                (SELECT e.status_persetujuan FROM enrollments e WHERE e.peserta_id = p.id ORDER BY e.id DESC LIMIT 1) AS status_enroll
            FROM peserta p
            WHERE p.user_id = ? AND p.tenant_id = ?
            LIMIT 1
        ");
        $stmtCek->execute([$user['id'], $tenant['id']]);
        $cek = $stmtCek->fetch();

        if ($cek && ($cek['status_enroll'] === 'disetujui' || $cek['status_kyc_global'] === 'terverifikasi')) {
            $_SESSION['peserta_id'] = (int)$cek['id'];
            header('Location: peserta/dashboard.php');
        } elseif ($cek && $cek['status_kyc_global'] === 'menunggu') {
            $_SESSION['peserta_id'] = (int)$cek['id'];
            header('Location: peserta/status_pendaftaran.php');
        } else {
            header('Location: peserta/biodata.php');
        }
        exit;
    } else {
        $error = 'Email atau password peserta salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Program &amp; Akun | <?= e($tenant['nama_lpk']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #F1F5F9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .tenant-pill { background-color: #CCFBF1; color: #0F766E; font-weight: 600; font-size: .85rem; }
        .card-ui { border: 1px solid #CBD5E1; border-radius: 12px; background: #fff; }
        .prog-card { cursor: pointer; transition: border-color .15s, background .15s; }
        .prog-card.selected { border: 2px solid #1D4ED8 !important; background-color: #EFF6FF; }
    </style>
</head>
<body>

<nav class="navbar bg-white border-bottom py-2">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><span class="badge bg-primary me-2">LPK</span>LPK-Hub Multi-Tenant</a>
        <span class="badge rounded-pill tenant-pill px-3 py-2">Tenant Aktif: <?= e($tenant['nama_lpk']) ?> (<?= e($tenant['kota']) ?>)</span>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">← Ganti LPK</a>
    </div>
</nav>

<div class="container my-4">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Panel Kiri: Pilih Program -->
        <div class="col-12 col-lg-6">
            <div class="card-ui p-4 h-100">
                <h5 class="fw-bold mb-1">1. Pilih Program Pelatihan &amp; Gelombang</h5>
                <p class="text-muted small mb-3"><?= e($tenant['nama_lpk']) ?> membuka program bersertifikat berikut:</p>

                <?php foreach ($programs as $i => $p): ?>
                    <div class="border rounded-3 p-3 mb-3 prog-card <?= $i === 0 ? 'selected' : '' ?>" onclick="pilihProgram(<?= (int)$p['id'] ?>, this)">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="fw-bold mb-1"><?= e($p['nama_program']) ?></h6>
                                <small class="text-muted d-block"><?= e($p['gelombang']) ?> • <?= (int)$p['durasi_minggu'] ?> Minggu • <?= e($p['metode']) ?></small>
                                <small class="text-success fw-semibold">Kuota: <?= (int)$p['terisi'] ?>/<?= (int)$p['kuota_peserta'] ?> Terisi</small>
                            </div>
                            <span class="badge bg-primary badge-sel <?= $i === 0 ? '' : 'd-none' ?>">DIPILIH</span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="alert alert-info mb-0 small mt-3">
                    <strong>Persyaratan Verifikasi Identitas (AI KYC):</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        <li>Siapkan E-KTP asli (foto jelas, tidak buram/fotokopi)</li>
                        <li>Lakukan verifikasi wajah Selfie dengan kamera aktif</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Panel Kanan: Tab Registrasi & Login -->
        <div class="col-12 col-lg-6">
            <div class="card-ui p-4 h-100">
                <h5 class="fw-bold mb-3">2. Akun Peserta (Registrasi / Login)</h5>
                <ul class="nav nav-pills nav-fill mb-3 bg-light p-1 rounded-3">
                    <li class="nav-item"><button class="nav-link <?= $activeTab === 'register' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabReg" type="button">Registrasi Peserta</button></li>
                    <li class="nav-item"><button class="nav-link <?= $activeTab === 'login' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabLog" type="button">Login Peserta</button></li>
                </ul>

                <div class="tab-content">
                    <!-- Tab Daftar -->
                    <div class="tab-pane fade <?= $activeTab === 'register' ? 'show active' : '' ?>" id="tabReg">
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                            <input type="hidden" name="program_id" class="input-program-id" value="<?= (int)($programs[0]['id'] ?? 0) ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap Peserta</label>
                                <input type="text" name="nama_lengkap" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat Email Aktif</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nomor WhatsApp Aktif</label>
                                <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kata Sandi (min. 6 karakter)</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Daftar &amp; Lanjut Lengkapi Biodata →</button>
                        </form>
                    </div>

                    <!-- Tab Login -->
                    <div class="tab-pane fade <?= $activeTab === 'login' ? 'show active' : '' ?>" id="tabLog">
                        <form method="POST">
                            <input type="hidden" name="action" value="login">
                            <input type="hidden" name="program_id" class="input-program-id" value="<?= (int)($programs[0]['id'] ?? 0) ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email Peserta</label>
                                <input type="email" name="email" class="form-control" placeholder="adhitama.peserta@email.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kata Sandi</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn text-white w-100 fw-semibold py-2" style="background:#0D9488;">Masuk &amp; Lanjutkan Pendaftaran →</button>
                        </form>
                        <div class="mt-3 p-2 bg-light border rounded small text-muted">
                            Akun demo seed: <code>adhitama.peserta@email.com</code> / pass: <code>123456</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function pilihProgram(id, el) {
    document.querySelectorAll('.prog-card').forEach(c => {
        c.classList.remove('selected');
        c.querySelector('.badge-sel').classList.add('d-none');
    });
    el.classList.add('selected');
    el.querySelector('.badge-sel').classList.remove('d-none');
    document.querySelectorAll('.input-program-id').forEach(i => i.value = id);
}
</script>
</body>
</html>