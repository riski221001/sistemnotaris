<?php
require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ==============================
   GET ALL LEMBAGA
============================== */
$institutions = $pdo->query("SELECT * FROM institutions ORDER BY name ASC")->fetchAll();

/* ==============================
   CREATE TAHAPAN
============================== */
if (isset($_POST['add_stage'])) {
    csrf_check();

    $institution_id = intval($_POST['institution_id']);
    $stage_name     = trim($_POST['stage_name']);
    $stage_order    = intval($_POST['stage_order']);
    $require_docnum = isset($_POST['require_document_number']) ? 1 : 0;

    if ($stage_name !== "") {
        $stmt = $pdo->prepare("
            INSERT INTO institution_stages (institution_id, stage_name, stage_order, require_document_number)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$institution_id, $stage_name, $stage_order, $require_docnum]);
    }

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   UPDATE TAHAPAN
============================== */
if (isset($_POST['update_stage'])) {
    csrf_check();

    $id             = intval($_POST['id']);
    $institution_id = intval($_POST['institution_id']);
    $stage_name     = trim($_POST['stage_name']);
    $stage_order    = intval($_POST['stage_order']);
    $require_docnum = isset($_POST['require_document_number']) ? 1 : 0;

    if ($stage_name !== "") {
        $stmt = $pdo->prepare("
            UPDATE institution_stages
            SET institution_id=?, stage_name=?, stage_order=?, require_document_number=?
            WHERE id=?
        ");
        $stmt->execute([$institution_id, $stage_name, $stage_order, $require_docnum, $id]);
    }

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   DELETE TAHAPAN
============================== */
if (isset($_POST['delete_stage'])) {
    csrf_check();
    $id = intval($_POST['delete_stage']);

    $pdo->prepare("DELETE FROM institution_stages WHERE id=?")->execute([$id]);

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   ADD DATE FIELD LABEL
============================== */
if (isset($_POST['add_date_field'])) {
    csrf_check();

    $stage_id   = intval($_POST['stage_id']);
    $label      = trim($_POST['label']);
    $required   = isset($_POST['required']) ? 1 : 0;
    $sort_order = intval($_POST['sort_order']);

    if ($label !== "") {
        $stmt = $pdo->prepare("
            INSERT INTO stage_date_fields (stage_id, label, is_required, sort_order)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$stage_id, $label, $required, $sort_order]);
    }

    header("Location: tahapan.php");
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

    $stmt = $pdo->prepare("
        UPDATE stage_date_fields
        SET label=?, is_required=?, sort_order=?
        WHERE id=?
    ");
    $stmt->execute([$label, $required, $sort_order, $id]);

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   DELETE DATE FIELD
============================== */
if (isset($_POST['delete_date_field'])) {
    csrf_check();
    $id = intval($_POST['delete_date_field']);

    $pdo->prepare("DELETE FROM stage_date_fields WHERE id=?")->execute([$id]);

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   ADD DOC FIELD LABEL
============================== */
if (isset($_POST['add_doc_field'])) {
    csrf_check();

    $stage_id   = intval($_POST['stage_id']);
    $label      = trim($_POST['label']);
    $sort_order = intval($_POST['sort_order']);

    if ($label !== "") {
        $pdo->prepare("
            INSERT INTO stage_doc_fields (stage_id, label, sort_order)
            VALUES (?, ?, ?)
        ")->execute([$stage_id, $label, $sort_order]);
    }

    header("Location: tahapan.php");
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

    header("Location: tahapan.php");
    exit;
}

/* ==============================
   DELETE DOC FIELD
============================== */
if (isset($_POST['delete_doc_field'])) {
    csrf_check();

    $id = intval($_POST['delete_doc_field']);

    $pdo->prepare("DELETE FROM stage_doc_fields WHERE id=?")->execute([$id]);

    header("Location: tahapan.php");
    exit;
}


/* ==============================
   READ ALL STAGES & PAGINATION
============================== */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$total_data  = $pdo->query("
    SELECT COUNT(*) 
    FROM institution_stages s
    JOIN institutions i ON s.institution_id = i.id
")->fetchColumn();
$total_pages = ceil($total_data / $limit);

$rows = $pdo->query("
    SELECT s.*, i.name AS institution
    FROM institution_stages s
    JOIN institutions i ON s.institution_id = i.id
    ORDER BY s.institution_id, s.stage_order ASC
    LIMIT $limit OFFSET $offset
")->fetchAll();

/* ==============================
   GET DATE FIELD LABELS PER STAGE
============================== */
$date_fields = [];

$doc_fields = [];
$tmp2 = $pdo->query("SELECT * FROM stage_doc_fields ORDER BY stage_id, sort_order ASC")->fetchAll();
foreach ($tmp2 as $d) {
    $doc_fields[$d['stage_id']][] = $d;
}


$tmp = $pdo->query("SELECT * FROM stage_date_fields ORDER BY stage_id, sort_order ASC")->fetchAll();
foreach ($tmp as $d) {
    $date_fields[$d['stage_id']][] = $d;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola Tahapan Lembaga</title>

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
                Kelola Tahapan Lembaga
            </h3>

            <small class="text-muted">
                Pengaturan tahapan proses di setiap lembaga
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- ADD TAHAPAN BUTTON -->
    <div class="mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStageModal">
            <i class="bi bi-plus-circle"></i> Kelola Tahapan
        </button>
    </div>

    <!-- MODAL ADD TAHAPAN -->
    <div class="modal fade" id="addStageModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Tahapan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">
                        <label class="mb-2">Lembaga</label>
                        <select name="institution_id" class="form-control" required>
                            <?php foreach($institutions as $i): ?>
                                <option value="<?= $i['id']; ?>"><?= e($i['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="mb-2">Nama Tahapan</label>
                        <input type="text" name="stage_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="mb-2">Urutan Tahapan</label>
                        <input type="number" name="stage_order" class="form-control" value="1" required>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="require_document_number" id="reqDocAdd">
                            <label class="form-check-label" for="reqDocAdd">
                                Memerlukan Nomor Berkas
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button name="add_stage" class="btn btn-primary"><i class="bi bi-save"></i> Tambah Tahapan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- LIST TAHAPAN -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-list-task"></i> Daftar Tahapan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th width="170">Lembaga</th>
                            <th width="200">Tahapan</th>
                            <th width="90">Urutan</th>
                            <th width="120">No. Berkas?</th>
                            <th>Field Tanggal</th>
                            <th width="280">Aksi</th>
                        </tr>
                    </thead>

        <tbody>
            <?php $no = $offset + 1; ?>
            <?php foreach($rows as $r): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= e($r['institution']); ?></td>
                    <td><?= e($r['stage_name']); ?></td>
                    <td><?= e($r['stage_order']); ?></td>
                    <td>
                    <?php if ($r['require_document_number']): ?>
                        Ya
                        <?php if (!empty($doc_fields[$r['id']])): ?>
                            <ul>
                                <?php foreach ($doc_fields[$r['id']] as $df): ?>
                                    <li><?= e($df['label']); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <i class="text-muted">1 nomor berkas (default)</i>
                        <?php endif; ?>
                    <?php else: ?>
                        Tidak
                    <?php endif; ?>
                </td>


                    <td>
                        <?php if (!empty($date_fields[$r['id']])): ?>
                            <ul>
                            <?php foreach($date_fields[$r['id']] as $f): ?>
                                <li>
                                    <?= e($f['label']); ?>
                                    (<?= $f['is_required'] ? 'Wajib' : 'Opsional'; ?>)
                                </li>
                            <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <i class="text-muted">Belum ada</i>
                        <?php endif; ?>
                    </td>

                    <td>

                        <!-- Edit Tahapan -->
                        <button class="btn btn-warning btn-sm mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editStage<?= $r['id']; ?>"
                                title="Edit Tahapan">
                            <i class="bi bi-pencil-square"></i>
                        </button>

                        <!-- Delete Tahapan -->
                        <button class="btn btn-danger btn-sm mb-1"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteStageModal<?= $r['id']; ?>"
                                title="Hapus Tahapan">
                            <i class="bi bi-trash"></i>
                        </button>

                        <!-- Kelola Field -->
                        <a href="tahapan_field.php?stage_id=<?= $r['id']; ?>"
                           class="btn btn-info btn-sm mb-1 text-white">
                            <i class="bi bi-calendar-check"></i> Kelola Field
                        </a>

                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>

                </table>
            </div>

            <!-- PAGINATION -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i == $page ? 'active' : '') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>">
                                <?= $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

</div>


<!-- ===========================
     MODAL EDIT TAHAPAN
=========================== -->
<?php foreach($rows as $r): ?>
<div class="modal fade" id="editStage<?= $r['id']; ?>">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Edit Tahapan</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="id" value="<?= e($r['id']); ?>">

                <div class="mb-3">
                    <label>Lembaga</label>
                    <select name="institution_id" class="form-control" required>
                        <?php foreach($institutions as $i): ?>
                            <option value="<?= $i['id']; ?>"
                                <?= $i['id'] == $r['institution_id'] ? 'selected' : '' ?>>
                                <?= e($i['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Nama Tahapan</label>
                    <input type="text" name="stage_name" class="form-control"
                           value="<?= e($r['stage_name']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Urutan Tahapan</label>
                    <input type="number" name="stage_order" class="form-control"
                           value="<?= e($r['stage_order']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>
                        <input type="checkbox" name="require_document_number"
                            <?= $r['require_document_number'] ? 'checked' : '' ?>>
                        Tahapan memerlukan nomor berkas
                    </label>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button name="update_stage" class="btn btn-success"><i class="bi bi-check-circle"></i> Update</button>
            </div>

        </form>
    </div>
</div>

<!-- MODAL DELETE TAHAPAN -->
<div class="modal fade" id="deleteStageModal<?= $r['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Tahapan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="delete_stage" value="<?= $r['id']; ?>">
                <p>Yakin ingin menghapus tahapan <b><?= e($r['stage_name']); ?></b>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Hapus</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

