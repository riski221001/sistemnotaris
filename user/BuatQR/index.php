<?php
require_once "../../config.php";
require_login();
require_user();

require_once 'qrlib/qrlib.php';

/* =======================
   KONFIGURASI
======================= */

// Load passphrase dari ENV (AMAN)
$passphrase = getenv('QR_SECRET') ?: 'NIL5OH#ESF';
if (!$passphrase) {
    die("❌ QR_SECRET belum diset.");
}

// Folder QR (relatif terhadap file ini)
$qr_dir = 'qr_codes';
if (!file_exists($qr_dir)) {
    mkdir($qr_dir, 0755, true);
}

/* =======================
   FUNGSI ENKRIPSI
======================= */
function encrypt($plaintext, $passphrase) {
    $key = hash('sha256', $passphrase, true);
    $iv  = openssl_random_pseudo_bytes(16);

    $ciphertext = openssl_encrypt(
        $plaintext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    return base64_encode($iv . $ciphertext);
}

/* =======================
   DEFAULT VARIABLE
======================= */
$resultQR = false;
$filepath = '';

/* =======================
   PROSES FORM
======================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis   = trim($_POST['jenis']);
    $nomor   = trim($_POST['nomor']);
    $nama    = trim($_POST['nama']);
    $tanggal = $_POST['tanggal'];

    // Validasi tanggal
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        die("❌ Format tanggal tidak valid.");
    }

    // Data QR
    $data = "Jenis akta: $jenis\n"
          . "Nomor dokumen: $nomor\n"
          . "Nama client: $nama\n"
          . "Tanggal penerbitan dokumen: $tanggal\n"
          . "Dokumen ini sah dan diterbitkan oleh notaris (NAMA_NOTARIS)";

    $encrypted = encrypt($data, $passphrase);

    // Nama file aman
    $tgl_format = date('d-m-Y', strtotime($tanggal));
    $filename   = "$tgl_format - $jenis - $nama.png";
    $filename   = substr($filename, 0, 120);
    $filename_safe = preg_replace('/[^A-Za-z0-9 _\-\.]/', '', $filename);

    $filepath = $qr_dir . '/' . $filename_safe;

    // Generate QR
    QRcode::png($encrypted, $filepath, QR_ECLEVEL_L, 5);

    $resultQR = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat QR Akta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Tidak perlu CSS tambahan, sudah ditangani oleh sidebar.php -->
</head>
<body>
<?php include "../sidebar.php"; ?>
<div class="content">
    <div class="topbar d-flex justify-content-between align-items-center">
        <div>
            <h3 class="page-title">Buat QR Akta Notaris</h3>
            <small class="text-muted">Generate QR code untuk akta notaris</small>
        </div>
    </div>

    <div class="card card-custom">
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
                <button type="submit" class="btn btn-primary"><i class="bi bi-qr-code"></i> Buat QR</button>
            </form>
        </div>
    </div>

    <?php if ($resultQR && file_exists($filepath)): ?>
        <div class="card card-custom mt-4">
            <div class="card-header bg-success text-white fw-bold">
                QR Code Berhasil Dibuat
            </div>
            <div class="card-body text-center">
                <img src="<?= htmlspecialchars($filepath); ?>" class="img-fluid mb-3" style="max-width:300px;">
                <div class="d-grid gap-2 d-md-block">
                    <a href="<?= htmlspecialchars($filepath); ?>" download class="btn btn-success">
                        <i class="bi bi-download"></i> Unduh QR Code
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>