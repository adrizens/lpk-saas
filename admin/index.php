<?php
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin_lpk') {
    header('Location: verifikasi_kyc.php');
    exit;
}
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'super_admin') {
    header('Location: ../super_admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("
        SELECT u.*, t.nama_lpk, t.kode_tenant, t.slug AS tenant_slug
        FROM users u
        LEFT JOIN tenants t ON u.tenant_id = t.id
        WHERE u.email = ? AND u.role IN ('admin_lpk','super_admin') AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['nama_user']   = $user['nama_lengkap'];
        $_SESSION['role']        = $user['role'];
        $_SESSION['tenant_id']   = $user['tenant_id'];
        $_SESSION['tenant_nama'] = $user['nama_lpk'];
        $_SESSION['kode_tenant'] = $user['kode_tenant'];
        $_SESSION['tenant_slug'] = $user['tenant_slug'];

        if ($user['role'] === 'super_admin') {
            header('Location: ../super_admin/index.php');
        } else {
            header('Location: verifikasi_kyc.php');
        }
        exit;
    } else {
        $error = 'Email atau password admin salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin LPK &amp; Super Admin | LPK-Hub SaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0F172A; font-family: 'Segoe UI', system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .login-card { background: #fff; border-radius: 16px; padding: 36px; max-width: 440px; width: 100%; margin: auto; box-shadow: 0 20px 40px rgba(0,0,0,0.3); }
    </style>
</head>
<body>
<div class="container">
    <div class="login-card">
        <div class="text-center mb-4">
            <span class="badge bg-primary px-3 py-2 mb-2">LPK-HUB SAAS</span>
            <h4 class="fw-bold mb-1">Portal Admin &amp; Super Admin</h4>
            <p class="small text-muted mb-0">Masuk untuk mengelola verifikasi KYC, presensi, &amp; laporan dinas</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Admin</label>
                <input type="email" name="email" class="form-control" placeholder="admin@lpkmaju.id" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Kata Sandi</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mb-3">Masuk Dashboard</button>
        </form>

        <div class="p-3 bg-light border rounded small text-muted">
            <strong>Akun Demo (password: <code>123456</code>):</strong><br>
            • Admin LPK: <code>admin@lpkmaju.id</code><br>
            • Super Admin: <code>superadmin@lpk-hub.id</code>
        </div>
        <div class="text-center mt-3">
            <a href="../index.php" class="small text-decoration-none">← Kembali ke Portal Utama</a>
        </div>
    </div>
</div>
</body>
</html>