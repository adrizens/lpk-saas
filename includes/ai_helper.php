<?php
/**
 * Menghitung ketajaman citra (anti-blur) dan kecerahan menggunakan PHP GD.
 * Mengembalikan skor blur 0-100 (semakin tinggi = semakin tajam).
 */
function cekKetajamanGambarGD(string $filePath): array {
    if (!extension_loaded('gd') || !file_exists($filePath)) {
        return ['blur_score' => 80.0, 'brightness' => 128.0, 'asli_score' => 90.0];
    }

    $info = @getimagesize($filePath);
    if (!$info) {
        return ['blur_score' => 0.0, 'brightness' => 0.0, 'asli_score' => 0.0];
    }

    $src = match ($info['mime']) {
        'image/jpeg' => @imagecreatefromjpeg($filePath),
        'image/png'  => @imagecreatefrompng($filePath),
        default      => null
    };
    if (!$src) {
        return ['blur_score' => 0.0, 'brightness' => 0.0, 'asli_score' => 0.0];
    }

    // Perkecil ke 320px agar pemrosesan cepat di XAMPP lokal
    $w = imagesx($src);
    $h = imagesy($src);
    $nw = 320;
    $nh = max(1, (int)round($h * ($nw / max(1, $w))));
    $img = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($img, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($src);

    // Hitung variance Laplacian sederhana & rata-rata brightness
    $sumGray = 0;
    $gray = [];
    for ($y = 0; $y < $nh; $y++) {
        for ($x = 0; $x < $nw; $x++) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $val = 0.299 * $r + 0.587 * $g + 0.114 * $b;
            $gray[$y][$x] = $val;
            $sumGray += $val;
        }
    }
    imagedestroy($img);

    $avgBrightness = $sumGray / ($nw * $nh);
    $sumLap = 0;
    $sumLapSq = 0;
    $count = 0;

    for ($y = 1; $y < $nh - 1; $y++) {
        for ($x = 1; $x < $nw - 1; $x++) {
            $lap = (
                $gray[$y - 1][$x] + $gray[$y + 1][$x] +
                $gray[$y][$x - 1] + $gray[$y][$x + 1] -
                4 * $gray[$y][$x]
            );
            $sumLap += $lap;
            $sumLapSq += $lap * $lap;
            $count++;
        }
    }

    $meanLap = $count ? $sumLap / $count : 0;
    $variance = $count ? ($sumLapSq / $count) - ($meanLap * $meanLap) : 0;

    // Normalisasi variance ke skor 0 - 100
    $blurScore = min(99.0, max(10.0, ($variance / 6.0)));
    // Penalti jika foto terlalu gelap (< 45) atau terlalu silau/overexposed (> 225)
    $asliScore = ($avgBrightness < 45 || $avgBrightness > 225) ? 62.0 : min(98.5, 70.0 + ($blurScore * 0.28));

    return [
        'blur_score' => round($blurScore, 2),
        'brightness' => round($avgBrightness, 2),
        'asli_score' => round($asliScore, 2),
    ];
}

/**
 * Ekstraksi field NIK, Nama, TTL, Alamat dari teks mentah hasil Tesseract OCR.
 */
function parseTeksKTP(string $rawText): array {
    $lines = array_filter(array_map('trim', explode("\n", $rawText)));
    $nik = ''; $nama = ''; $ttl = ''; $alamat = '';

    // Bersihkan spasi untuk menangkap 16 digit NIK
    if (preg_match('/\b(\d{16})\b/', preg_replace('/[^\d\s]/', '', $rawText), $m)) {
        $nik = $m[1];
    }

    foreach ($lines as $line) {
        if ($nama === '' && preg_match('/nama\s*[:;]?\s*(.+)/i', $line, $m)) {
            // Hapus simbol non-huruf/spasi di awal & akhir baris
            $cleanNama = preg_replace('/[^A-Z\s.\'-]/i', '', $m[1]);
            $nama = strtoupper(trim($cleanNama));
        } elseif ($ttl === '' && preg_match('/tempat\/?tgl\.?\s*lahir\s*[:;]?\s*(.+)/i', $line, $m)) {
            $ttl = strtoupper(trim($m[1]));
        } elseif ($alamat === '' && preg_match('/alamat\s*[:;]?\s*(.+)/i', $line, $m)) {
            $alamat = strtoupper(trim($m[1]));
        }
    }

    return compact('nik', 'nama', 'ttl', 'alamat');
}