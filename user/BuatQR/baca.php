<?php
/* =====================
   SECRET KEY (HARUS SAMA)
===================== */
$passphrase = getenv('QR_SECRET') ?: 'NIL5OH#ESF';
if (!$passphrase) {
    die("❌ QR_SECRET belum diset");
}

/* =====================
   FUNGSI DEKRIPSI
===================== */
function decrypt_secure($encoded, $secret) {

    $key = hash('sha256', $secret, true);
    $data = base64_decode($encoded, true);

    if ($data === false || strlen($data) < 48) {
        return ['error' => 'Data QR tidak valid'];
    }

    $iv         = substr($data, 0, 16);
    $hmac       = substr($data, 16, 32);
    $ciphertext = substr($data, 48);

    // Validasi HMAC
    $calc_hmac = hash_hmac('sha256', $iv . $ciphertext, $key, true);
    if (!hash_equals($hmac, $calc_hmac)) {
        return ['error' => 'QR tidak sah atau sudah dimodifikasi'];
    }

    $plaintext = openssl_decrypt(
        $ciphertext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($plaintext === false) {
        return ['error' => 'Gagal dekripsi'];
    }

    $json = json_decode($plaintext, true);
    if (!$json) {
        return ['error' => 'Payload rusak'];
    }

    return $json;
}

/* =====================
   INPUT DARI FORM
===================== */
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1️⃣ Dari hasil scan kamera (string)
    if (!empty($_POST['qr_text'])) {
        $result = decrypt_secure(trim($_POST['qr_text']), $passphrase);
    }

    // 2️⃣ Dari upload file QR (PNG)
    if (!empty($_FILES['qr_file']['tmp_name'])) {

        if (!extension_loaded('gd')) {
            die("❌ PHP GD extension belum aktif");
        }

        $img = imagecreatefrompng($_FILES['qr_file']['tmp_name']);
        if (!$img) {
            die("❌ File bukan PNG valid");
        }

        // Baca QR menggunakan zbar (CLI wajib)
        $tmp = tempnam(sys_get_temp_dir(), 'qr');
        imagepng($img, $tmp);

        $output = shell_exec("zbarimg --raw " . escapeshellarg($tmp));
        unlink($tmp);

        if (!$output) {
            die("❌ QR tidak terbaca");
        }

        $result = decrypt_secure(trim($output), $passphrase);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Verifikasi QR Akta</title>
</head>
<body>
<h2>🔍 Verifikasi QR Akta</h2>

<form method="POST" enctype="multipart/form-data">
    <h4>📷 Scan Kamera (copy hasil scan)</h4>
    <textarea name="qr_text" rows="4" cols="60"
        placeholder="Tempel hasil scan QR di sini"></textarea><br><br>

    <h4>📁 Upload File QR (.png)</h4>
    <input type="file" name="qr_file" accept="image/png"><br><br>

    <button type="submit">🔓 Verifikasi QR</button>
</form>

<?php if ($result): ?>
<hr>
<h3>📄 Hasil Verifikasi</h3>

<?php if (isset($result['error'])): ?>
    <p style="color:red;"><b>❌ <?= htmlspecialchars($result['error']) ?></b></p>
<?php else: ?>
    <ul>
        <li><b>Jenis Akta:</b> <?= htmlspecialchars($result['jenis']) ?></li>
        <li><b>Nomor Dokumen:</b> <?= htmlspecialchars($result['nomor']) ?></li>
        <li><b>Nama Client:</b> <?= htmlspecialchars($result['nama']) ?></li>
        <li><b>Tanggal:</b> <?= htmlspecialchars($result['tanggal']) ?></li>
        <li><b>Dibuat:</b> <?= date('d-m-Y H:i:s', $result['issued']) ?></li>
    </ul>
    <p style="color:green;"><b>✅ QR VALID & ASLI</b></p>
<?php endif; ?>
<?php endif; ?>

</body>
</html>
