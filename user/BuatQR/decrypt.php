<?php
// Load library dan passphrase
$passphrase = 'NIL5OH#ESF';
if (!$passphrase) {
    die("❌ Environment variable 'QR_SECRET' belum diset.");
}

// Fungsi unpad PKCS7
function pkcs7_unpad($data) {
    $length = ord(substr($data, -1));
    if ($length > 16) return $data;
    return substr($data, 0, -$length);
}

// Fungsi dekripsi
function decrypt($encoded_cipher, $passphrase) {
    $key = hash('sha256', $passphrase, true);
    $cipher = base64_decode($encoded_cipher);
    $iv = substr($cipher, 0, 16);
    $ciphertext = substr($cipher, 16);
    $decrypted = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return pkcs7_unpad($decrypted);
}

// Cek apakah data dikirim
$hasil = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['data']);

    // Validasi base64
    if (!base64_decode($input, true)) {
        $hasil = "❌ Data tidak valid (bukan base64).";
    } else {
        try {
            $hasil = nl2br(htmlspecialchars(decrypt($input, $passphrase), ENT_QUOTES, 'UTF-8'));
        } catch (Exception $e) {
            $hasil = "❌ Gagal dekripsi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dekripsi QR Akta</title>
</head>
<body>
    <h2>🔍 Dekripsi Data QR Code</h2>
    <form method="POST">
        <label>Isi QR (Base64 hasil scan):</label><br>
        <textarea name="data" rows="5" cols="60" required></textarea><br>
        <button type="submit">🔓 Dekripsi</button>
    </form>

    <?php if ($hasil): ?>
        <h3>📄 Hasil Dekripsi:</h3>
        <div style="white-space:pre-line;border:1px solid #ccc;padding:10px;background:#f9f9f9;"><?php echo $hasil; ?></div>
    <?php endif; ?>

    <br><a href="index.php">⬅️ Kembali ke Pembuatan QR</a>
</body>
</html>
