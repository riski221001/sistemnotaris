<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

// Ambil data asal berkas & lembaga
$source_types = $pdo->query("SELECT * FROM source_types ORDER BY name ASC")->fetchAll();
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

    // Header CSV sesuai table documents
    fputcsv($output, [
        "tanggal_masuk (YYYY-MM-DD)",
        "no_berkas",
        "nama_objek",
        "nama_pemohon",
        "lokasi",
        "status_bayar (DP/LUNAS/opsional)",
        "dp_amount (opsional)",
        "cost_amount (opsional)",
        "proses (nama lembaga / opsional)"
    ]);

    // contoh baris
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
    $proses_default = trim($_POST['proses_default']); // dipilih user di form (opsional)

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] != 0) {
        $error = "File CSV tidak valid.";
    } else {
        $file_tmp = $_FILES['csv_file']['tmp_name'];

        if (($handle = fopen($file_tmp, "r")) !== false) {

            $row = 0;

            while (($data = fgetcsv($handle, 10000, ",")) !== false) {

                if ($row === 0) { $row++; continue; }

                // Ambil kolom CSV
                $tanggal       = trim($data[0] ?? "");
                $no_berkas     = trim($data[1] ?? "");
                $nama_objek    = trim($data[2] ?? "");
                $nama_pemohon  = trim($data[3] ?? "");
                $lokasi        = trim($data[4] ?? "");
                $status_bayar  = trim($data[5] ?? "");
                $dp_amount     = trim($data[6] ?? "");
                $cost_amount   = trim($data[7] ?? "");
                $proses_csv    = trim($data[8] ?? "");

                // Wajib diisi
                if ($tanggal=="" || $no_berkas=="" || $nama_objek=="" || $nama_pemohon=="" || $lokasi=="") {
                    continue;
                }

                // Status bayar boleh kosong
                if (!in_array($status_bayar, ["DP", "LUNAS"])) {
                    $status_bayar = "-";
                }

                // Tentukan proses:
                // 1. Jika CSV ada proses → pakai CSV
                // 2. Jika CSV kosong → pakai proses_default (dari dropdown)
                $proses = $proses_csv !== "" ? $proses_csv : $proses_default;

                // Validasi proses terhadap tabel institutions
                if ($proses !== "") {
                    $cek = $pdo->prepare("SELECT name FROM institutions WHERE name=? LIMIT 1");
                    $cek->execute([$proses]);
                    if (!$cek->fetch()) {
                        $proses = ""; // jika tidak ada → kosongkan
                    }
                }

                // Cek duplikasi nomer berkas
                $dup = $pdo->prepare("SELECT id FROM documents WHERE no_berkas=? LIMIT 1");
                $dup->execute([$no_berkas]);
                if ($dup->fetch()) {
                    continue;
                }

                // Insert sesuai table documents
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Import Data Berkas Masuk</h3>
            <small class="text-muted">Import data dari file CSV</small>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card card-custom mb-4">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-upload"></i> Import CSV
        </div>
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
                    <label>Pilih Proses (Lembaga) Default<br><small class="text-muted">(opsional, dipakai jika kolom proses CSV kosong)</small></label>
                    <select name="proses_default" class="form-control">
                        <option value="">(Tanpa Proses)</option>
                        <?php foreach ($institutions as $i): ?>
                            <option value="<?= e($i['name']); ?>"><?= e($i['name']); ?></option>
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

    <div class="card card-custom">
        <div class="card-header bg-primary text-white py-3">
            <i class="bi bi-download"></i> Download Template CSV per Asal Berkas
        </div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
                <?php foreach ($source_types as $s): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <?= e($s['name']); ?>
                        <a class="btn btn-success btn-sm" href="?download_template=<?= $s['id']; ?>">
                            <i class="bi bi-download"></i> Download Template
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
