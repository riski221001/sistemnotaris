<?php
require_once "../config.php";
require_login();
require_admin();

csrf_token();

$stage_id = intval($_GET['stage_id'] ?? 0);
if (!$stage_id) {
    header("Location: tahapan.php");
    exit;
}

// Get stage info
$stage_stmt = $pdo->prepare("
    SELECT s.*, i.name AS institution_name
    FROM institution_stages s
    JOIN institutions i ON i.id = s.institution_id
    WHERE s.id = ?
");
$stage_stmt->execute([$stage_id]);
$stage = $stage_stmt->fetch();

if (!$stage) {
    header("Location: tahapan.php");
    exit;
}

$msg = '';

/* ==============================
   ADD DATE FIELD
============================== */
if (isset($_POST['add_date_field'])) {
    csrf_check();
    $label      = trim($_POST['label']);
    $required   = isset($_POST['required']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order']);

    if ($label !== "") {
        $pdo->prepare("
            INSERT INTO stage_date_fields (stage_id, label, is_required, sort_order)
            VALUES (?, ?, ?, ?)
        ")->execute([$stage_id, $label, $required, $sort_order]);
        $msg = 'field_date_added';
    }
    header("Location: tahapan_field.php?stage_id=$stage_id&msg=$msg");
    exit;
}

/* ==============================
   UPDATE DATE FIELD
============================== */
if (isset($_POST['update_date_field'])) {
    csrf_check();
    $id         = intval($_POST['id']);
    $label      = trim($_POST['label']);
    $required   = isset($_POST['required']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order']);

    $pdo->prepare("
        UPDATE stage_date_fields
        SET label=?, is_required=?, sort_order=?
        WHERE id=?
    ")->execute([$label, $required, $sort_order, $id]);

    header("Location: tahapan_field.php?stage_id=$stage_id&msg=updated");
    exit;
}

/* ==============================
   DELETE DATE FIELD
============================== */
if (isset($_POST['delete_date_field'])) {
    csrf_check();
    $id = intval($_POST['delete_date_field']);
    $pdo->prepare("DELETE FROM stage_date_fields WHERE id=?")->execute([$id]);
    header("Location: tahapan_field.php?stage_id=$stage_id&msg=deleted");
    exit;
}

/* ==============================
   ADD DOC FIELD
============================== */
if (isset($_POST['add_doc_field'])) {
    csrf_check();
    $label      = trim($_POST['label']);
    $sort_order = intval($_POST['sort_order']);

    if ($label !== "") {
        $pdo->prepare("
            INSERT INTO stage_doc_fields (stage_id, label, sort_order)
            VALUES (?, ?, ?)
        ")->execute([$stage_id, $label, $sort_order]);
    }
    header("Location: tahapan_field.php?stage_id=$stage_id&msg=doc_added");
    exit;
}

/* ==============================
   UPDATE DOC FIELD
============================== */
if (isset($_POST['update_doc_field'])) {
    csrf_check();
    $id         = intval($_POST['id']);
    $label      = trim($_POST['label']);
    $sort_order = intval($_POST['sort_order']);

    $pdo->prepare("
        UPDATE stage_doc_fields
        SET label=?, sort_order=?
        WHERE id=?
    ")->execute([$label, $sort_order, $id]);

    header("Location: tahapan_field.php?stage_id=$stage_id&msg=updated");
    exit;
}

/* ==============================
   DELETE DOC FIELD
============================== */
if (isset($_POST['delete_doc_field'])) {
    csrf_check();
    $id = intval($_POST['delete_doc_field']);
    $pdo->prepare("DELETE FROM stage_doc_fields WHERE id=?")->execute([$id]);
    header("Location: tahapan_field.php?stage_id=$stage_id&msg=deleted");
    exit;
}

/* ==============================
   READ DATA
============================== */
$date_fields = $pdo->prepare("SELECT * FROM stage_date_fields WHERE stage_id=? ORDER BY sort_order ASC");
$date_fields->execute([$stage_id]);
$date_fields = $date_fields->fetchAll();

$doc_fields = $pdo->prepare("SELECT * FROM stage_doc_fields WHERE stage_id=? ORDER BY sort_order ASC");
$doc_fields->execute([$stage_id]);
$doc_fields = $doc_fields->fetchAll();

$alert_msg = '';
if (isset($_GET['msg'])) {
    $msgs = [
        'field_date_added' => 'Field tanggal berhasil ditambahkan.',
        'doc_added' => 'Field nomor berkas berhasil ditambahkan.',
        'updated' => 'Data berhasil diperbarui.',
        'deleted' => 'Data berhasil dihapus.',
    ];
    $alert_msg = $msgs[$_GET['msg']] ?? '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Field Tahapan - <?= e($stage['stage_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f4f7fb; font-family:'Segoe UI',sans-serif; }
        .content { margin-left:260px; padding:30px; }
        .topbar { background:white; padding:20px; border-radius:20px; margin-bottom:25px; box-shadow:0 4px 15px rgba(0,0,0,.05); }
        .page-title { font-weight:700; margin:0; }
        .card-custom { border:none; border-radius:20px; box-shadow:0 4px 15px rgba(0,0,0,.05); }
        .table { vertical-align:middle; }
        .table thead { background:#111827; color:white; }
        .btn { border-radius:10px; }
        .form-control { border-radius:10px; }
        @media(max-width:768px){ .content { margin-left:0; padding:15px; } }
    </style>
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center">
        <div>
            <h3 class="page-title">Kelola Field Tahapan</h3>
            <small class="text-muted">
                <b><?= e($stage['institution_name']); ?></b> → <?= e($stage['stage_name']); ?>
            </small>
        </div>
        <a href="tahapan.php" class="btn btn-dark">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if ($alert_msg): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($alert_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- =================== FIELD TANGGAL =================== -->
        <div class="col-md-6 mb-4">
            <div class="card card-custom h-100">
                <div class="card-header bg-info text-white py-3">
                    <i class="bi bi-calendar-check"></i> Field Tanggal
                </div>
                <div class="card-body">

                    <!-- Form Tambah -->
                    <form method="POST" class="border rounded p-3 mb-4 bg-light">
                        <h6 class="mb-3">Tambah Field Tanggal Baru</h6>
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                        <div class="mb-2">
                            <label>Label</label>
                            <input type="text" name="label" class="form-control" placeholder="Contoh: Tanggal Pengajuan" required>
                        </div>
                        <div class="mb-2">
                            <label>Urutan</label>
                            <input type="number" name="sort_order" value="0" class="form-control">
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="required" id="reqDateNew">
                            <label class="form-check-label" for="reqDateNew">Wajib diisi?</label>
                        </div>
                        <button name="add_date_field" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> Tambah
                        </button>
                    </form>

                    <!-- List Field -->
                    <?php if (!empty($date_fields)): ?>
                        <?php foreach ($date_fields as $f): ?>
                            <form method="POST" class="border rounded p-2 mb-2 bg-white">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="id" value="<?= $f['id']; ?>">
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <label class="small">Label</label>
                                        <input type="text" name="label" class="form-control form-control-sm" value="<?= e($f['label']); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small">Sort</label>
                                        <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= $f['sort_order']; ?>">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="required" <?= $f['is_required'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label small">Wajib</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end gap-1">
                                        <button name="update_date_field" class="btn btn-success btn-sm">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button name="delete_date_field" value="<?= $f['id']; ?>"
                                                onclick="return confirm('Hapus field ini?')"
                                                class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted fst-italic">Belum ada field tanggal.</p>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <!-- =================== FIELD NOMOR BERKAS =================== -->
        <div class="col-md-6 mb-4">
            <div class="card card-custom h-100">
                <div class="card-header bg-secondary text-white py-3">
                    <i class="bi bi-file-earmark-text"></i> Field Nomor Berkas
                    <?php if (!$stage['require_document_number']): ?>
                        <small class="ms-2 opacity-75">(Tahapan tidak memerlukan nomor berkas)</small>
                    <?php endif; ?>
                </div>
                <div class="card-body">

                    <?php if (!$stage['require_document_number']): ?>
                        <div class="alert alert-warning">
                            Tahapan ini tidak memerlukan nomor berkas. Aktifkan dulu di halaman <a href="tahapan.php">Kelola Tahapan</a>.
                        </div>
                    <?php else: ?>

                    <!-- Form Tambah -->
                    <form method="POST" class="border rounded p-3 mb-4 bg-light">
                        <h6 class="mb-3">Tambah Field Nomor Berkas Baru</h6>
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                        <div class="mb-2">
                            <label>Nama Field</label>
                            <input type="text" name="label" class="form-control" placeholder="Contoh: Nomor BPN" required>
                        </div>
                        <div class="mb-3">
                            <label>Urutan</label>
                            <input type="number" name="sort_order" value="0" class="form-control">
                        </div>
                        <button name="add_doc_field" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> Tambah
                        </button>
                    </form>

                    <!-- List Field -->
                    <?php if (!empty($doc_fields)): ?>
                        <?php foreach ($doc_fields as $df): ?>
                            <form method="POST" class="border rounded p-2 mb-2 bg-white">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="id" value="<?= $df['id']; ?>">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="small">Label</label>
                                        <input type="text" name="label" class="form-control form-control-sm" value="<?= e($df['label']); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small">Sort</label>
                                        <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= $df['sort_order']; ?>">
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end gap-1">
                                        <button name="update_doc_field" class="btn btn-success btn-sm">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button name="delete_doc_field" value="<?= $df['id']; ?>"
                                                onclick="return confirm('Hapus field ini?')"
                                                class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted fst-italic">Belum ada field nomor berkas (akan menggunakan default 1 field).</p>
                    <?php endif; ?>

                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
