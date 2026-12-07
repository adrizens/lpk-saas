<?php
session_start();

$tenant_id = $_GET['tenant'] ?? 'lpk-maju';
$tenants = $_SESSION['tenants'] ?? [
    'lpk-maju' => ['nama' => 'LPK Maju Bersama Surakarta', 'kota' => 'Surakarta', 'program' => ['Web Development Dasar', 'Desain UI/UX']]
];
$current_lpk = $tenants[$tenant_id] ?? reset($tenants);

if (!isset($_SESSION['peserta'])) {
    $_SESSION['peserta'] = [
        [
            'id' => 'REG-001',
            'tenant' => 'lpk-maju',
            'nama' => 'Budi Santoso',
            'nik' => '3372011505010002',
            'tgl_lahir' => '2001-05-15',
            'kategori_usia' => 'Dewasa (18+ Tahun)',
            'jenis_dokumen' => 'KTP-el',
            'program' => 'Web Development Dasar',
            'skor_cocok' => 100,
            'status_sistem' => 'Terverifikasi',
            'status_admin' => 'Disetujui',
            'catatan' => 'Data KTP-el cocok 100% dengan biodata.',
            'waktu' => '2026-12-07 09:15'
        ],
        [
            'id' => 'REG-002',
            'tenant' => 'lpk-maju',
            'nama' => 'Alya Putri',
            'nik' => '3372045208120001',
            'tgl_lahir' => '2012-08-12',
            'kategori_usia' => 'Anak-anak (< 17 Tahun)',
            'jenis_dokumen' => 'KIA / KK',
            'program' => 'Desain UI/UX',
            'skor_cocok' => 82,
            'status_sistem' => 'Perlu Diperiksa',
            'status_admin' => 'Menunggu Review',
            'catatan' => 'Perbedaan penulisan nama tengah pada KIA; persetujuan wali terlampir.',
            'waktu' => '2026-12-07 10:30'
        ]
    ];
}

$hasil_proses = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_input = trim($_POST['nama']);
    $nik_input = trim($_POST['nik']);
    $tgl_lahir = $_POST['tgl_lahir'];
    $kategori_usia = $_POST['kategori_usia'];
    $jenis_dokumen = $_POST['jenis_dokumen'];
    $program = $_POST['program'];
    $nama_wali = trim($_POST['nama_wali'] ?? '');

    $ocr_nama = trim($_POST['simulasi_ocr_nama']);
    $ocr_nik = trim($_POST['simulasi_ocr_nik']);

    $duplikat = false;
    foreach ($_SESSION['peserta'] as $p) {
        if ($p['tenant'] === $tenant_id && $p['nik'] === $nik_input) {
            $duplikat = true;
            break;
        }
    }

    similar_text(strtoupper($nama_input), strtoupper($ocr_nama), $persen_nama);
    $nik_cocok = ($nik_input === $ocr_nik);

    if ($duplikat) {
        $status_sistem = 'Perlu Perbaikan';
        $skor = 0;
        $catatan = 'Terdeteksi pendaftaran ganda: NIK/Nomor Identitas sudah terdaftar di LPK ini.';
    } elseif ($nik_cocok && $persen_nama >= 90) {
        $status_sistem = 'Terverifikasi';
        $skor = round($persen_nama);
        $catatan = 'NIK dan Nama sesuai dengan hasil pembacaan AI OCR (' . $skor . '%).';
    } elseif ($nik_cocok && $persen_nama >= 70) {
        $status_sistem = 'Perlu Diperiksa';
        $skor = round($persen_nama);
        $catatan = 'NIK sesuai, namun terdapat perbedaan minor pada ejaan nama OCR (' . $skor . '%).';
    } else {
        $status_sistem = 'Perlu Perbaikan';
        $skor = round($persen_nama);
        $catatan = 'NIK atau Nama tidak sesuai dengan dokumen yang diunggah (Skor: ' . $skor . '%).';
    }

    $new_record = [
        'id' => 'REG-00' . (count($_SESSION['peserta']) + 1),
        'tenant' => $tenant_id,
        'nama' => $nama_input,
        'nik' => $nik_input,
        'tgl_lahir' => $tgl_lahir,
        'kategori_usia' => $kategori_usia,
        'jenis_dokumen' => $jenis_dokumen,
        'nama_wali' => $nama_wali,
        'program' => $program,
        'skor_cocok' => $skor,
        'status_sistem' => $status_sistem,
        'status_admin' => 'Menunggu Review',
        'catatan' => $catatan,
        'waktu' => date('Y-m-d H:i')
    ];

    $_SESSION['peserta'][] = $new_record;
    $hasil_proses = $new_record;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Peserta & AI OCR | <?= $current_lpk['nama'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fb; }
        .step-badge { width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #0d6efd; color: #fff; font-weight: bold; font-size: 14px; }
        .ocr-box { background: #eef6ff; border: 1px dashed #0d6efd; border-radius: 10px; padding: 15px; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-arrow-left me-2"></i><?= $current_lpk['nama'] ?></a>
        <a href="lpk/index.php?tenant=<?= $tenant_id ?>" class="btn btn-outline-info btn-sm">Lihat Hasil di Dashboard Admin</a>
    </div>
</nav>

<div class="container my-5" style="max-width: 850px;">
    <?php if ($hasil_proses): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-cpu text-primary me-2"></i>Hasil Pemeriksaan AI OCR & Validasi Sistem</h5>
                    <?php
                        $badge = 'bg-success';
                        if ($hasil_proses['status_sistem'] === 'Perlu Diperiksa') $badge = 'bg-warning text-dark';
                        if ($hasil_proses['status_sistem'] === 'Perlu Perbaikan') $badge = 'bg-danger';
                    ?>
                    <span class="badge <?= $badge ?> fs-6 px-3 py-2"><?= $hasil_proses['status_sistem'] ?></span>
                </div>
                <p class="mb-2"><strong>ID Pendaftaran:</strong> <?= $hasil_proses['id'] ?> | <strong>Skor Kecocokan:</strong> <?= $hasil_proses['skor_cocok'] ?>%</p>
                <div class="alert alert-light border mb-3">
                    <strong>Analisis Sistem:</strong> <?= $hasil_proses['catatan'] ?>
                </div>
                <div class="d-flex gap-2">
                    <a href="lpk/index.php?tenant=<?= $tenant_id ?>" class="btn btn-primary">Buka Dashboard Admin LPK untuk Verifikasi Akhir</a>
                    <a href="register_kyc.php?tenant=<?= $tenant_id ?>" class="btn btn-outline-secondary">Daftar Peserta Lain</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="fw-bold mb-0">Formulir Pendaftaran Peserta & Verifikasi Identitas AI OCR</h5>
            <small class="text-muted">Mendukung pendaftaran lintas usia (Anak-anak, Remaja, dan Dewasa)</small>
        </div>
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">1</span>
                        <h6 class="fw-bold mb-0">Pilih Kelompok Usia & Program Pelatihan</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kelompok Usia Peserta</label>
                            <select name="kategori_usia" id="kategoriUsia" class="form-select" onchange="aturDokumenUsia()" required>
                                <option value="Dewasa (18+ Tahun)">Dewasa (18 Tahun ke atas)</option>
                                <option value="Remaja (17 Tahun)">Remaja (17 Tahun)</option>
                                <option value="Anak-anak (< 17 Tahun)">Anak-anak (Di bawah 17 Tahun)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Program Pelatihan</label>
                            <select name="program" class="form-select" required>
                                <?php foreach ($current_lpk['program'] as $prog): ?>
                                    <option value="<?= $prog ?>"><?= $prog ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">2</span>
                        <h6 class="fw-bold mb-0">Biodata Peserta</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Lengkap Sesuai Identitas</label>
                            <input type="text" name="nama" id="inputNama" class="form-control" placeholder="Contoh: Siti Aminah" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIK / Nomor Identitas</label>
                            <input type="text" name="nik" id="inputNik" class="form-control" placeholder="16 digit NIK" maxlength="16" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Lahir</label>
                            <input type="date" name="tgl_lahir" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dokumen Identitas yang Digunakan</label>
                            <input type="text" name="jenis_dokumen" id="jenisDokumen" class="form-control bg-light" value="KTP-el" readonly>
                        </div>
                    </div>

                    <div id="boxWali" class="alert alert-warning mt-3 d-none">
                        <h6 class="fw-bold"><i class="bi bi-people-fill me-1"></i>Mekanisme Persetujuan Orang Tua / Wali</h6>
                        <p class="small mb-2">Peserta di bawah 17 tahun menggunakan KIA atau Kartu Keluarga (KK) dengan pendampingan wali.</p>
                        <input type="text" name="nama_wali" class="form-control form-control-sm mb-2" placeholder="Nama Lengkap Orang Tua / Wali">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="setujuWali">
                            <label class="form-check-label small" for="setujuWali">Saya selaku orang tua/wali menyetujui pendaftaran dan verifikasi dokumen peserta ini.</label>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="step-badge">3</span>
                        <h6 class="fw-bold mb-0">Unggah Dokumen & Ekstraksi AI OCR (Tesseract / PaddleOCR)</h6>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Foto Dokumen (<span id="labelUpload">KTP-el</span>)</label>
                        <input type="file" class="form-control" accept="image/*" onchange="simulasiScanOCR()">
                    </div>

                    <div class="ocr-box">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-primary small"><i class="bi bi-robot me-1"></i>Preview Hasil Ekstraksi Teks AI OCR (Simulasi Prototype)</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="salinDariBiodata()">Salin Otomatis dari Biodata</button>
                        </div>
                        <p class="small text-muted mb-2">Ubah teks di bawah ini untuk menguji skenario <strong>Cocok (Terverifikasi)</strong>, <strong>Typo Ringan (Perlu Diperiksa)</strong>, atau <strong>Tidak Cocok (Perlu Perbaikan)</strong>:</p>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Hasil OCR Nama:</label>
                                <input type="text" name="simulasi_ocr_nama" id="ocrNama" class="form-control form-control-sm" placeholder="Otomatis terisi saat pilih file..." required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Hasil OCR NIK:</label>
                                <input type="text" name="simulasi_ocr_nik" id="ocrNik" class="form-control form-control-sm" placeholder="Otomatis terisi saat pilih file..." required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Kirim Pendaftaran & Jalankan Pencocokan AI
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function aturDokumenUsia() {
    const usia = document.getElementById('kategoriUsia').value;
    const dok = document.getElementById('jenisDokumen');
    const lbl = document.getElementById('labelUpload');
    const boxWali = document.getElementById('boxWali');

    if (usia === 'Anak-anak (< 17 Tahun)') {
        dok.value = 'KIA / Kartu Keluarga (KK)';
        lbl.innerText = 'KIA atau Kartu Keluarga (KK)';
        boxWali.classList.remove('d-none');
    } else if (usia === 'Remaja (17 Tahun)') {
        dok.value = 'KTP-el / Surat Keterangan';
        lbl.innerText = 'KTP-el atau Dokumen Identitas Remaja';
        boxWali.classList.add('d-none');
    } else {
        dok.value = 'KTP-el';
        lbl.innerText = 'KTP-el';
        boxWali.classList.add('d-none');
    }
}

function salinDariBiodata() {
    document.getElementById('ocrNama').value = document.getElementById('inputNama').value;
    document.getElementById('ocrNik').value = document.getElementById('inputNik').value;
}

function simulasiScanOCR() {
    salinDariBiodata();
}
</script>
</body>
</html>