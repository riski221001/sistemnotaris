<?php
/* ============================================================
   DEBUG MODE
============================================================ */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "../../config.php";

/* ============================================================
   QR DECRYPT SETUP
============================================================ */
require_once __DIR__ . '/vendor/autoload.php';

use Zxing\QrReader;

$passphrase = 'NIL5OH#ESF';

/* ============================================================
   HELPER ESCAPE
============================================================ */
if (!function_exists('e')) {
    function e($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

/* ============================================================
   FUNGSI DEKRIPSI
============================================================ */
function pkcs7_unpad($data) {
    $length = ord(substr($data, -1));

    if ($length < 1 || $length > 16) {
        return $data;
    }

    return substr($data, 0, -$length);
}

function decrypt($encoded_cipher, $passphrase) {

    $key = hash('sha256', $passphrase, true);

    $cipher = base64_decode($encoded_cipher, true);

    if ($cipher === false || strlen($cipher) < 17) {
        throw new Exception("Cipher tidak valid");
    }

    $iv = substr($cipher, 0, 16);
    $ciphertext = substr($cipher, 16);

    $decrypted = openssl_decrypt(
        $ciphertext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($decrypted === false) {
        throw new Exception("Dekripsi gagal");
    }

    return pkcs7_unpad($decrypted);
}

/* ============================================================
   AJAX DARI KAMERA
============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qrdata'])) {

    try {

        $hasil = decrypt(trim($_POST['qrdata']), $passphrase);

        echo nl2br(htmlspecialchars($hasil, ENT_QUOTES, 'UTF-8'));

    } catch (Exception $e) {

        echo "❌ QR tidak valid atau bukan QR resmi.";
    }

    exit;
}

/* ============================================================
   UPLOAD FILE QR
============================================================ */
$hasil = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['qrfile'])) {

    $file = $_FILES['qrfile'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['png', 'jpg', 'jpeg'])) {

        $error = "❌ Format file harus PNG atau JPG.";

    } elseif ($file['error'] !== UPLOAD_ERR_OK) {

        $error = "❌ Upload gagal.";

    } else {

        $tmp = __DIR__ . "/temp_qr.$ext";

        move_uploaded_file($file['tmp_name'], $tmp);

        $qr = new QrReader($tmp);

        $text = $qr->text();

        unlink($tmp);

        if (!$text) {

            $error = "❌ QR tidak terbaca.";

        } else {

            try {

                $hasil = nl2br(htmlspecialchars(
                    decrypt($text, $passphrase),
                    ENT_QUOTES,
                    'UTF-8'
                ));

            } catch (Exception $e) {

                $error = "❌ QR tidak valid atau telah dimodifikasi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <title>Verifikasi QR Akta</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>

        body {
            background: #f5f7fb;
        }

        #reader {
            width: 320px;
            margin: auto;
        }

        #result {
            white-space: pre-line;
            border: 1px solid #ddd;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-primary shadow-sm">

    <div class="container">

        <span class="navbar-brand fw-bold">
            Verifikasi QR Akta
        </span>

    </div>

</nav>

<div class="container mt-4">

    <div class="text-center mb-4">

        <h3 class="fw-bold">
            Scan & Verifikasi QR Dokumen
        </h3>

        <p class="text-muted">
            Verifikasi keaslian dokumen notaris melalui QR Code
        </p>

    </div>

    <div class="row g-4">

        <!-- UPLOAD -->
        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-header fw-bold">
                    <i class="bi bi-image"></i>
                    Upload Gambar QR
                </div>

                <div class="card-body">

                    <form method="POST" enctype="multipart/form-data">

                        <input
                            type="file"
                            name="qrfile"
                            class="form-control mb-3"
                            accept=".png,.jpg,.jpeg"
                            required
                        >

                        <button class="btn btn-primary w-100">

                            <i class="bi bi-search"></i>
                            Scan & Verifikasi

                        </button>

                    </form>

                    <?php if ($error): ?>

                        <div class="alert alert-danger mt-3">
                            <?= $error; ?>
                        </div>

                    <?php endif; ?>

                    <?php if ($hasil): ?>

                        <div class="alert alert-success mt-3">

                            <strong>
                                ✅ Dokumen Valid
                            </strong>

                            <hr>

                            <?= $hasil; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- KAMERA -->
        <div class="col-md-6">

            <div class="card shadow-sm h-100">

                <div class="card-header fw-bold">

                    <i class="bi bi-camera"></i>
                    Scan via Kamera

                </div>

                <div class="card-body text-center">

                    <div id="reader"></div>

                    <div id="result" class="mt-3">

                        Hasil verifikasi akan tampil di sini...

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

const resultBox = document.getElementById('result');

function onScanSuccess(text) {

    scanner.clear();

    resultBox.innerHTML = "⏳ Memverifikasi QR...";

    fetch("scan_decrypt2.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: "qrdata=" + encodeURIComponent(text)

    })

    .then(res => res.text())

    .then(res => {

        resultBox.innerHTML =
            "<strong class='text-success'>QR VALID</strong><hr>" + res;

    })

    .catch(() => {

        resultBox.innerHTML = "❌ Gagal verifikasi QR.";

    });
}

const scanner = new Html5QrcodeScanner(
    "reader",
    {
        fps: 10,
        qrbox: 250
    }
);

scanner.render(onScanSuccess);

</script>

</body>
</html>