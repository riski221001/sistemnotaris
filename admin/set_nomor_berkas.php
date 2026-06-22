<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ============================================================
   AMBIL SETTING (HANYA 1 BARIS)
============================================================ */
$stmt = $pdo->query("SELECT * FROM setting_nomor_berkas ORDER BY id DESC LIMIT 1");
$setting = $stmt->fetch();

/* ============================================================
   SIMPAN / UPDATE SETTING
============================================================ */
if (isset($_POST['save'])) {
    csrf_check();

    $is_auto        = isset($_POST['is_auto']) ? 1 : 0;
    $start_number  = intval($_POST['start_number']);
    $separator     = trim($_POST['separator_char']);
    $suffix_year   = trim($_POST['suffix_year']);

    if ($start_number <= 0) {
        die("Nomor awal harus lebih dari 0");
    }

    if ($separator === '') {
        $separator = '/';
    }

    if ($setting) {
        // UPDATE
        $stmt = $pdo->prepare("
            UPDATE setting_nomor_berkas
            SET is_auto=?, start_number=?, separator_char=?, suffix_year=?
            WHERE id=?
        ");
        $stmt->execute([
            $is_auto,
            $start_number,
            $separator,
            $suffix_year,
            $setting['id']
        ]);
    } else {
        // INSERT PERTAMA
        $stmt = $pdo->prepare("
            INSERT INTO setting_nomor_berkas
            (is_auto, start_number, separator_char, suffix_year, last_number)
            VALUES (?, ?, ?, ?, 0)
        ");
        $stmt->execute([
            $is_auto,
            $start_number,
            $separator,
            $suffix_year
        ]);
    }

    header("Location: set_nomor_berkas.php?success=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Set Nomor Berkas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        body{
            background:#f4f7fb;
            font-family:'Segoe UI',sans-serif;
        }

        .content{
            margin-left:260px;
            padding:30px;
        }

        .topbar{
            background:white;
            padding:20px;
            border-radius:20px;
            margin-bottom:25px;
            box-shadow:0 4px 15px rgba(0,0,0,.05);
        }

        .page-title{
            font-weight:700;
            margin:0;
        }

        .card-custom{
            border:none;
            border-radius:20px;
            box-shadow:0 4px 15px rgba(0,0,0,.05);
        }

        .table{
            vertical-align:middle;
        }

        .table thead{
            background:#111827;
            color:white;
        }

        .btn{
            border-radius:10px;
        }

        .form-control{
            border-radius:10px;
            height:45px;
        }

        .modal-content{
            border-radius:20px;
            border:none;
        }

        @media(max-width:768px){

            .content{
                margin-left:0;
                padding:15px;
            }
        }

    </style>

</head>

<body>

<!-- SIDEBAR -->
<?php include "sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <!-- TOPBAR -->
    <div class="topbar d-flex justify-content-between align-items-center">

        <div>

            <h3 class="page-title">
                Pengaturan Nomor Berkas
            </h3>

            <small class="text-muted">
                Mengatur apakah nomor berkas di-generate otomatis atau diinput manual oleh user
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Pengaturan berhasil disimpan.
        </div>
    <?php endif; ?>

    <div class="card card-custom">
        <div class="card-header bg-primary text-white py-3">
            <i class="bi bi-gear"></i> Setting Nomor Berkas
        </div>
        <div class="card-body">

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input"
                           type="checkbox"
                           name="is_auto"
                           id="is_auto"
                           <?= !empty($setting['is_auto']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_auto">
                        Nomor Berkas Otomatis
                    </label>
                </div>

                <div class="mb-3">
                    <label>Nomor Awal</label>
                    <input type="number"
                           name="start_number"
                           class="form-control"
                           required
                           value="<?= e($setting['start_number'] ?? 1); ?>">
                    <small class="text-muted">
                        Digunakan saat pertama kali generate nomor otomatis.
                    </small>
                </div>

                <div class="mb-3">
                    <label>Separator</label>
                    <input type="text"
                           name="separator_char"
                           class="form-control"
                           value="<?= e($setting['separator_char'] ?? '/'); ?>">
                    <small class="text-muted">
                        Contoh: / atau -
                    </small>
                </div>

                <div class="mb-3">
                    <label>Tahun (Suffix)</label>
                    <input type="text"
                           name="suffix_year"
                           class="form-control"
                           required
                           value="<?= e($setting['suffix_year'] ?? date('Y')); ?>">
                    <small class="text-muted">
                        Bisa diisi manual (misal: 2025, 2026, dll).
                    </small>
                </div>

                <?php if ($setting): ?>
                    <div class="alert alert-info">
                        <b>Nomor terakhir digunakan:</b>
                        <?= e($setting['last_number']); ?>
                    </div>
                <?php endif; ?>

                <button name="save" class="btn btn-primary mt-3">
                    <i class="bi bi-save"></i> Simpan Pengaturan
                </button>
            </form>

        </div>
    </div>

</div>
</body>
</html>
