<?php
require_once 'qrlib/qrlib.php';

/* =====================
   SECRET KEY (WAJIB DI SERVER)
===================== */
$passphrase = getenv('QR_SECRET') ?: 'NIL5OH#ESF';
if (!$passphrase) {
    die("❌ QR_SECRET belum diset");
}

/* =====================
   ENKRIPSI AMAN
===================== */
function encrypt_secure($plaintext, $secret) {
    $key = hash('sha256', $secret, true);
    $iv  = random_bytes(16);

    $ciphertext = openssl_encrypt(
        $plaintext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    // HMAC untuk memastikan QR tidak dimodifikasi
    $hmac = hash_hmac('sha256', $iv . $ciphertext, $key, true);

    return base64_encode($iv . $hmac . $ciphertext);
}

/* =====================
   FOLDER QR
===================== */
$qr_dir = 'qr_codes';
if (!is_dir($qr_dir)) {
    mkdir($qr_dir, 0755, true);
}

/* =====================
   PROSES FORM
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jenis   = trim($_POST['jenis']);
    $nomor   = trim($_POST['nomor']);
    $nama    = trim($_POST['nama']);
    $tanggal = $_POST['tanggal'];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        die("❌ Format tanggal salah");
    }

    // DATA ASLI (TIDAK TERBACA DI QR)
    $payload = json_encode([
        'jenis'   => $jenis,
        'nomor'   => $nomor,
        'nama'    => $nama,
        'tanggal' => $tanggal,
        'issued'  => time()
    ], JSON_UNESCAPED_UNICODE);

    $encrypted = encrypt_secure($payload, $passphrase);

    $filename = hash('sha256', $encrypted) . '.png';
    $filepath = $qr_dir . '/' . $filename;

    QRcode::png($encrypted, $filepath, QR_ECLEVEL_H, 6);

    echo "<h3>✅ QR berhasil dibuat</h3>";
    echo "<img src='$filepath' width='300'><br>";
    echo "<p>QR ini <b>tidak bisa dibaca scanner biasa</b></p>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Buat QR Akta</title>
</head>
<body>
<h2>Buat QR Akta Notaris</h2>
<form method="POST">
    <input name="jenis" placeholder="Jenis Akta" required><br>
    <input name="nomor" placeholder="Nomor Dokumen" required><br>
    <input name="nama" placeholder="Nama Client" required><br>
    <input type="date" name="tanggal" required><br>
    <button type="submit">🔒 Buat QR Aman</button>
</form>
</body>
</html>
