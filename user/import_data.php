<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

// Ambil semua Asal Berkas
$source_types = $pdo->query("SELECT * FROM source_types ORDER BY name ASC")->fetchAll();

// Ambil semua lembaga
$institutions = $pdo->query("SELECT * FROM institutions ORDER BY name ASC")->fetchAll();

/* ============================================================
   DOWNLOAD TEMPLATE CSV
============================================================ */
if (isset($_GET['download_template'])) {

    $source_id = intval($_GET['download_template']);
    $find = $pdo->prepare("SELECT * FROM source_types WHERE id=?");
    $find->execute([$source_id]);
    $src = $find->fetch();

    if (!$src) {
        die("Asal berkas tidak ditemukan.");
    }

    $filename = "template_" . strtolower(str_replace(" ", "_", $src['name'])) . ".csv";

    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=$filename");

    $output = fopen("php://output", "w");

    // HEADER CSV sesuai struktur tabel documents
    fputcsv($output, [
        "tanggal_masuk (YYYY-MM-DD)",
        "no_berkas",
        "nama_objek",
        "nama_pemohon",
        "lokasi",
        "status_bayar (DP/LUNAS/OPSIONAL)",
        "dp_amount (opsional)",
        "cost_amount (opsional)",
        "proses (nama lembaga / opsional)"
    ]);

    // Contoh
    fputcsv($output, [
        "2025-01-01",
        "001/ABC/2025",
        "Contoh Objek",
        "Budi Santoso",
        "Jl Merdeka No 1",
        "DP",
        "500000",
        "1500000",
        $institutions[0]['name'] ?? ""
    ]);

    fclose($output);
    exit;
}

/* ============================================================
   IMPORT CSV
============================================================ */
$success = "";
$error = "";

if (isset($_POST['import'])) {
    csrf_check();

    $source_type_id = intval($_POST['source_type_id']);

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] != 0) {
        $error = "File CSV tidak valid.";
    } else {

        $file_tmp = $_FILES['csv_file']['tmp_name'];

        if (($handle = fopen($file_tmp, "r")) !== false) {

            $row = 0;

            while (($data = fgetcsv($handle, 10000, ",")) !== false) {

                // Lewati baris header
                if ($row === 0) { $row++; continue; }

                // Ambil semua kolom CSV
                $tanggal       = trim($data[0] ?? "");
                $no_berkas     = trim($data[1] ?? "");
                $nama_objek    = trim($data[2] ?? "");
                $nama_pemohon  = trim($data[3] ?? "");
                $lokasi        = trim($data[4] ?? "");
                $status_bayar  = trim($data[5] ?? "");
                $dp_amount     = trim($data[6] ?? "");
                $cost_amount   = trim($data[7] ?? "");
                $proses        = trim($data[8] ?? ""); // opsional

                // Validasi minimal kolom wajib
                if ($tanggal=="" || $no_berkas=="" || $nama_objek=="" || $nama_pemohon=="" || $lokasi=="") {
                    continue;
                }

                // Status bayar boleh kosong
                if ($status_bayar != "DP" && $status_bayar != "LUNAS") {
                    $status_bayar = "-"; // default seperti di berkas_masuk.php
                }

                // Proses boleh kosong
                if ($proses != "") {
                    // Cek apakah lembaga ada
                    $stmt_lem = $pdo->prepare("SELECT name FROM institutions WHERE name=? LIMIT 1");
                    $stmt_lem->execute([$proses]);
                    if (!$stmt_lem->fetch()) {
                        $proses = ""; // kalau tidak ada, kosongkan
                    }
                }

                // Cek duplikasi no berkas
                $dup = $pdo->prepare("SELECT id FROM documents WHERE no_berkas=? LIMIT 1");
                $dup->execute([$no_berkas]);
                if ($dup->fetch()) {
                    continue;
                }

                // Insert
                $stmt = $pdo->prepare("
                    INSERT INTO documents 
                    (no_berkas, source_type_id, nama_objek, nama_pemohon, lokasi, tanggal_masuk,
                     status_bayar, dp_amount, cost_amount, proses, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $no_berkas,
                    $source_type_id,
                    $nama_objek,
                    $nama_pemohon,
                    $lokasi,
                    $tanggal,
                    $status_bayar ?: "-",
                    $dp_amount ?: null,
                    $cost_amount ?: null,
                    $proses ?: "",
                    $_SESSION['user_id']
                ]);

                $row++;
            }

            fclose($handle);
            $success = "Import selesai. Total baris diproses: " . ($row - 1);
        } else {
            $error = "Gagal membaca file CSV.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import Data Berkas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">

    <h3>Import Data Berkas Masuk</h3>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Kembali</a>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">Import CSV</div>
        <div class="card-body">

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                <div class="mb-3">
                    <label>Pilih Asal Berkas</label>
                    <select name="source_type_id" class="form-control" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($source_types as $s): ?>
                            <option value="<?= $s['id']; ?>"><?= e($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>File CSV</label>
                    <input type="file" name="csv_file" class="form-control" required>
                </div>

                <button name="import" class="btn btn-primary">Import</button>
            </form>

        </div>
    </div>

    <hr>

    <h5>Download Template CSV</h5>
    <ul class="list-group">
        <?php foreach ($source_types as $s): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <?= e($s['name']); ?>
                <a href="?download_template=<?= $s['id']; ?>" class="btn btn-success btn-sm">
                    Download Template
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
