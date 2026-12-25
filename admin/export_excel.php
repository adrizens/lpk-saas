<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin_lpk') {
    exit('Akses ditolak.');
}

$tenantId = (int)$_SESSION['tenant_id'];
$jenis    = $_GET['jenis'] ?? 'presensi';
$filename = 'export_' . $jenis . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 agar Excel membaca karakter dengan benar

if ($jenis === 'kyc') {
    fputcsv($out, ['NIK', 'Nama Lengkap', 'Skor Keaslian KTP', 'Skor Blur', 'OCR NIK Cocok', 'Face Match (%)', 'Rekomendasi AI', 'Keputusan Admin']);
    $stmt = $pdo->prepare("
        SELECT p.nik, p.nama_lengkap, k.skor_keaslian_ktp, k.skor_ketajaman_blur,
               IF(k.nik_cocok=1,'Cocok','Selisih'), k.skor_face_match, k.rekomendasi_ai, k.keputusan_admin
        FROM verifikasi_kyc k JOIN peserta p ON k.peserta_id = p.id
        WHERE k.tenant_id = ? ORDER BY k.id DESC
    ");
    $stmt->execute([$tenantId]);
} else {
    fputcsv($out, ['Tanggal', 'Waktu', 'Jenis', 'Peserta', 'Program', 'Jarak GPS (m)', 'Status Radius', 'Status Hadir', 'Metode']);
    $stmt = $pdo->prepare("
        SELECT ps.tanggal, ps.waktu_absen, ps.jenis_presensi, p.nama_lengkap, pr.nama_program,
               ps.jarak_meter, ps.status_radius, ps.status_hadir, ps.metode_input
        FROM presensi ps
        JOIN peserta p ON ps.peserta_id = p.id
        JOIN programs pr ON ps.program_id = pr.id
        WHERE ps.tenant_id = ? ORDER BY ps.tanggal DESC, ps.waktu_absen ASC
    ");
    $stmt->execute([$tenantId]);
}

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($out, $row);
}
fclose($out);
exit;