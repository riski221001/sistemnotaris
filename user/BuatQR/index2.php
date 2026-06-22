<?php

require_once "../../config.php";

require_login();
require_user();


require_once 'qrlib/qrlib.php';

// Load passphrase dari environment variable
$passphrase = 'NIL5OH#ESF';
if (!$passphrase) {
    die("❌ Environment variable 'QR_SECRET' belum diset.");
}

// Fungsi enkripsi
function encrypt($plaintext, $passphrase) {
    $key = hash('sha256', $passphrase, true);
    $iv = openssl_random_pseudo_bytes(16);
    $padded = pkcs7_pad($plaintext);
    $ciphertext = openssl_encrypt($padded, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $ciphertext); // encoded agar QR tidak rusak
}

// Fungsi padding
function pkcs7_pad($data) {
    $block = 16;
    $pad = $block - (strlen($data) % $block);
    return $data . str_repeat(chr($pad), $pad);
}

// Buat folder QR jika belum ada
$qr_dir = 'qr_codes';
if (!file_exists($qr_dir)) {
    mkdir($qr_dir, 0755, true);
}

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitasi input
    $jenis = htmlspecialchars(trim($_POST['jenis']), ENT_QUOTES, 'UTF-8');
    $nomor = htmlspecialchars(trim($_POST['nomor']), ENT_QUOTES, 'UTF-8');
    $nama = htmlspecialchars(trim($_POST['nama']), ENT_QUOTES, 'UTF-8');
    $tanggal = $_POST['tanggal'];

    // Validasi tanggal
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        die("❌ Format tanggal tidak valid.");
    }

    // Format data
    $data = "Jenis akta: $jenis\nNomor dokumen: $nomor\nNama client: $nama\nTanggal penerbitan dokumen: $tanggal\nDokumen ini sah dan diterbitkan oleh notaris Devi Kurnia Sari, SH, M.Kn.";
    $encrypted = encrypt($data, $passphrase);

    // Nama file QR
    $tgl_format = date('d-m-Y', strtotime($tanggal));
    $filename = "$tgl_format - $jenis - $nama.png";
    $filename_safe = preg_replace('/[^A-Za-z0-9 _\-]/', '', $filename);
    $filepath = "$qr_dir/" . $filename_safe;

    // Buat QR Code
    QRcode::png($encrypted, $filepath);

    // Tampilkan hasil
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>QR Akta</title></head><body>";
    echo "<h3>QR Code Berhasil di buat</h3>";
    echo "<img src='$filepath' width='300'><br><br>";
    echo "<a href='index.php'>Kembali</a>";
    echo "</body></html>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat QR Akta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3> Buat QR Akta Notaris</h3>
        <a href="../dashboard.php" class="btn btn-secondary">
            Kembali ke Dashboard
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-bold">
            Form Pembuatan QR
        </div>

        <div class="card-body">

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Jenis Akta</label>
                    <input type="text" name="jenis" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Dokumen</label>
                    <input type="text" name="nomor" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Client</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tanggal Penerbitan</label>
                    <input type="date" name="tanggal" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">
                     Buat QR
                </button>
            </form>

        </div>
    </div>

    <?php if ($resultQR && $filepath): ?>
        <div class="card mt-4 shadow-sm">
            <div class="card-header bg-success text-white fw-bold">
                QR Code Berhasil Dibuat
            </div>
            <div class="card-body text-center">
                <img src="<?= $filepath; ?>" class="img-fluid mb-3" style="max-width:300px;">
                <div>
                    <a href="<?= $filepath; ?>" download class="btn btn-outline-success">
                         Download QR
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>