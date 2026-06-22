<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();
$user_id = $_SESSION['user_id'];

/* =========================================================
   PAGINATION
========================================================= */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$total_data  = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$total_pages = ceil($total_data / $limit);

/* =========================================================
   LIST DOKUMEN
========================================================= */
$docs_stmt = $pdo->prepare("
    SELECT d.*, s.name AS source_name, u.name AS creator_name
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    JOIN users u ON u.id = d.created_by
    ORDER BY d.id DESC
    LIMIT ? OFFSET ?
");
$docs_stmt->bindValue(1, $limit, PDO::PARAM_INT);
$docs_stmt->bindValue(2, $offset, PDO::PARAM_INT);
$docs_stmt->execute();
$documents = $docs_stmt->fetchAll();

/* =========================================================
   AJAX: DETAIL TAHAPAN
========================================================= */
if (isset($_GET['get_stage_detail'])) {
    $stage_id = intval($_GET['get_stage_detail']);

    $stage = $pdo->prepare("SELECT require_document_number FROM institution_stages WHERE id=?");
    $stage->execute([$stage_id]);

    $dates = $pdo->prepare("SELECT * FROM stage_date_fields WHERE stage_id=? ORDER BY sort_order");
    $dates->execute([$stage_id]);

    $docs = $pdo->prepare("SELECT * FROM stage_doc_fields WHERE stage_id=? ORDER BY sort_order");
    $docs->execute([$stage_id]);

    echo json_encode([
        'require_docnum' => (int)$stage->fetchColumn(),
        'date_fields'    => $dates->fetchAll(),
        'doc_fields'     => $docs->fetchAll()
    ]);
    exit;
}

/* =========================================================
   SIMPAN PROGRES BARU
========================================================= */
if (isset($_POST['save_progress'])) {
    csrf_check();

    $pdo->prepare("
        INSERT INTO document_institution_stage_progress
        (document_institution_id, stage_id, status, updated_by, notes, updated_at)
        VALUES (?, ?, 'completed', ?, ?, NOW())
    ")->execute([
        intval($_POST['doc_inst_id']),
        intval($_POST['stage_id']),
        $user_id,
        trim($_POST['notes'])
    ]);

    header("Location: tahapan_proses.php?doc=".$_POST['document_id']."&doc_inst=".$_POST['doc_inst_id']);
    exit;
}

/* =========================================================
   UPDATE PROGRES
========================================================= */
if (isset($_POST['update_progress'])) {
    csrf_check();

    $pdo->prepare("
        UPDATE document_institution_stage_progress
        SET status=?, notes=?, updated_at=NOW()
        WHERE id=?
    ")->execute([
        $_POST['status'],
        trim($_POST['notes']),
        intval($_POST['progress_id'])
    ]);

    header("Location: tahapan_proses.php?doc=".$_POST['document_id']."&doc_inst=".$_POST['doc_inst_id']);
    exit;
}

/* =========================================================
   UPDATE REALISASI
========================================================= */
if (isset($_POST['save_realisasi'])) {
    csrf_check();

    $pdo->prepare("
        UPDATE document_institutions
        SET realisasi_date=?
        WHERE id=?
    ")->execute([
        $_POST['realisasi_date'] ?: null,
        intval($_POST['doc_inst_id'])
    ]);

    header("Location: tahapan_proses.php?doc=".$_POST['document_id']."&doc_inst=".$_POST['doc_inst_id']);
    exit;
}

/* =========================================================
   DETAIL DOKUMEN
========================================================= */
$selected_doc = null;
$document_institutions = [];
$doc_inst = null;
$stages = [];
$progress_list = [];

if (isset($_GET['doc'])) {
    $doc_id = intval($_GET['doc']);

    $stmt = $pdo->prepare("
        SELECT d.*, u.name AS creator_name
        FROM documents d
        JOIN users u ON u.id = d.created_by
        WHERE d.id=?
    ");
    $stmt->execute([$doc_id]);
    $selected_doc = $stmt->fetch();

    if ($selected_doc) {

        $di = $pdo->prepare("
            SELECT di.*, i.name AS institution_name
            FROM document_institutions di
            JOIN institutions i ON i.id = di.institution_id
            WHERE di.document_id=?
        ");
        $di->execute([$doc_id]);
        $document_institutions = $di->fetchAll();

        if (isset($_GET['doc_inst'])) {
            $doc_inst_id = intval($_GET['doc_inst']);

            $stmt = $pdo->prepare("
                SELECT di.*, i.name AS institution_name
                FROM document_institutions di
                JOIN institutions i ON i.id = di.institution_id
                WHERE di.id=?
            ");
            $stmt->execute([$doc_inst_id]);
            $doc_inst = $stmt->fetch();

            if ($doc_inst) {

                $st = $pdo->prepare("
                    SELECT * FROM institution_stages
                    WHERE institution_id=?
                    ORDER BY stage_order
                ");
                $st->execute([$doc_inst['institution_id']]);
                $stages = $st->fetchAll();

                $pg = $pdo->prepare("
                    SELECT p.*, s.stage_name, u.name AS user_name
                    FROM document_institution_stage_progress p
                    JOIN institution_stages s ON s.id=p.stage_id
                    JOIN users u ON u.id=p.updated_by
                    WHERE p.document_institution_id=?
                    ORDER BY s.stage_order, p.updated_at
                ");
                $pg->execute([$doc_inst_id]);
                $progress_list = $pg->fetchAll();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tahapan Proses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
<h3>Tahapan Proses Berkas</h3>
<a href="dashboard.php" class="btn btn-secondary mb-3">Kembali</a>

<!-- ================= LIST DOKUMEN ================= -->
<table class="table table-bordered">
<thead class="table-dark">
<tr>
<th width="50">No</th>
<th>No Berkas</th>
<th>Pemohon</th>
<th>Lokasi</th>
<th>Tanggal</th>
<th>Asal</th>
<th>Input Oleh</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php $no = $offset + 1; ?>
<?php foreach($documents as $d): ?>
<tr>
<td><?= $no++; ?></td>
<td><?= e($d['no_berkas']); ?></td>
<td><?= e($d['nama_pemohon']); ?></td>
<td><?= e($d['lokasi']); ?></td>
<td><?= date("d/m/Y", strtotime($d['tanggal_masuk'])); ?></td>
<td><?= e($d['source_name']); ?></td>
<td><?= e($d['creator_name']); ?></td>
<td><a href="?doc=<?= $d['id']; ?>" class="btn btn-info btn-sm">Proses</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php if ($selected_doc): ?>
<hr>

<h5>Dokumen: <?= e($selected_doc['no_berkas']); ?> — <?= e($selected_doc['nama_pemohon']); ?></h5>

<form method="GET" class="mb-3">
<input type="hidden" name="doc" value="<?= $selected_doc['id']; ?>">
<label>Pilih Lembaga</label>
<select name="doc_inst" class="form-control" onchange="this.form.submit()" required>
<option value="">-- pilih lembaga --</option>
<?php foreach($document_institutions as $di): ?>
<option value="<?= $di['id']; ?>" <?= ($doc_inst && $doc_inst['id']==$di['id'])?'selected':'' ?>>
<?= e($di['institution_name']); ?>
</option>
<?php endforeach; ?>
</select>
</form>

<?php if ($doc_inst): ?>

<div class="alert alert-info d-flex justify-content-between">
<div>
<b>Tanggal Realisasi:</b>
<?= $doc_inst['realisasi_date'] ? date("d/m/Y", strtotime($doc_inst['realisasi_date'])) : 'Belum ada'; ?>
</div>
<button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalRealisasi">Edit</button>
</div>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
<input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">
<input type="hidden" name="doc_inst_id" value="<?= $doc_inst['id']; ?>">

<select name="stage_id" class="form-control mb-2" required>
<option value="">-- pilih tahapan --</option>
<?php foreach($stages as $s): ?>
<option value="<?= $s['id']; ?>"><?= e($s['stage_name']); ?></option>
<?php endforeach; ?>
</select>

<textarea name="notes" class="form-control mb-2" placeholder="Catatan"></textarea>
<button name="save_progress" class="btn btn-primary">Tambah Progres</button>
</form>

<hr>

<table class="table table-bordered">
<thead>
<tr>
<th>Tahapan</th><th>Status</th><th>Oleh</th><th>Waktu</th><th>Catatan</th>
</tr>
</thead>
<tbody>
<?php foreach($progress_list as $p): ?>
<tr>
<td><?= e($p['stage_name']); ?></td>
<td><?= e($p['status']); ?></td>
<td><?= e($p['user_name']); ?></td>
<td><?= e($p['updated_at']); ?></td>
<td>
<?= nl2br(e($p['notes'])); ?>
<button class="btn btn-warning btn-sm mt-1" data-bs-toggle="modal" data-bs-target="#edit<?= $p['id']; ?>">Edit</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php endif; endif; ?>
</div>

<!-- MODAL REALISASI -->
<?php if ($doc_inst): ?>
<div class="modal fade" id="modalRealisasi">
<div class="modal-dialog">
<form method="POST" class="modal-content">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
<input type="hidden" name="save_realisasi" value="1">
<input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">
<input type="hidden" name="doc_inst_id" value="<?= $doc_inst['id']; ?>">
<div class="modal-body">
<label>Tanggal Realisasi</label>
<input type="date" name="realisasi_date" class="form-control"
value="<?= $doc_inst['realisasi_date'] ? date('Y-m-d', strtotime($doc_inst['realisasi_date'])) : '' ?>">
</div>
<div class="modal-footer">
<button class="btn btn-success">Simpan</button>
</div>
</form>
</div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
