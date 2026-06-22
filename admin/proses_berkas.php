<?php
require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ============================================================
   PAGINATION
============================================================ */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

/* ============================================================
   FILTER
============================================================ */
$filter_source      = $_GET['source_type'] ?? "";
$filter_user        = $_GET['user_id'] ?? "";
$filter_institution = $_GET['institution'] ?? "";
$filter_start_date  = $_GET['start_date'] ?? "";
$filter_end_date    = $_GET['end_date'] ?? "";

$where  = [];
$params = [];

if ($filter_source !== "") {
    $where[]  = "d.source_type_id = ?";
    $params[] = $filter_source;
}

if ($filter_user !== "") {
    $where[]  = "d.created_by = ?";
    $params[] = $filter_user;
}

if ($filter_institution !== "") {
    $where[] = "EXISTS (
        SELECT 1 FROM document_institutions di
        WHERE di.document_id = d.id
          AND di.institution_id = ?
    )";
    $params[] = $filter_institution;
}

if ($filter_start_date !== "") {
    $where[]  = "d.tanggal_masuk >= ?";
    $params[] = $filter_start_date;
}

if ($filter_end_date !== "") {
    $where[]  = "d.tanggal_masuk <= ?";
    $params[] = $filter_end_date;
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* ============================================================
   COUNT DATA
============================================================ */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM documents d $where_sql");
$countStmt->execute($params);
$totalData  = $countStmt->fetchColumn();
$totalPages = ceil($totalData / $limit);

/* ============================================================
   FETCH DOCUMENTS
============================================================ */
$docsStmt = $pdo->prepare("
    SELECT d.*, 
           u.username, 
           s.name AS source_name
    FROM documents d
    LEFT JOIN users u ON u.id = d.created_by
    LEFT JOIN source_types s ON s.id = d.source_type_id
    $where_sql
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$docsStmt->execute($params);
$documents = $docsStmt->fetchAll();

/* ============================================================
   MAP LEMBAGA PER DOKUMEN
============================================================ */
$instMap = [];

$instStmt = $pdo->query("
    SELECT di.document_id, di.institution_id, i.name
    FROM document_institutions di
    JOIN institutions i ON i.id = di.institution_id
");

foreach ($instStmt->fetchAll() as $row) {
    $instMap[$row['document_id']][] = $row;
}

/* ============================================================
   SUPPORTING DATA
============================================================ */
$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();
$sources = $pdo->query("SELECT id, name FROM source_types ORDER BY name")->fetchAll();
$institutions = $pdo->query("SELECT id, name FROM institutions ORDER BY name")->fetchAll();

/* ============================================================
   FUNCTIONS
============================================================ */
function get_doc_inst($pdo, $doc_id, $institution_id) {
    $q = $pdo->prepare("
        SELECT * FROM document_institutions
        WHERE document_id=? AND institution_id=?
    ");
    $q->execute([$doc_id, $institution_id]);
    return $q->fetch();
}

function get_stages($pdo, $institution_id) {
    $q = $pdo->prepare("
        SELECT * FROM institution_stages
        WHERE institution_id=?
        ORDER BY stage_order ASC
    ");
    $q->execute([$institution_id]);
    return $q->fetchAll();
}

function get_realisasi_date($pdo, $doc_id, $institution_id) {
    $q = $pdo->prepare("
        SELECT realisasi_date
        FROM document_institutions
        WHERE document_id=? AND institution_id=?
    ");
    $q->execute([$doc_id, $institution_id]);
    return $q->fetchColumn();
}

function get_progress_with_details($pdo, $doc_inst_id) {

    $q = $pdo->prepare("
        SELECT p.*, s.stage_name
        FROM document_institution_stage_progress p
        JOIN institution_stages s ON s.id = p.stage_id
        WHERE p.document_institution_id=?
        ORDER BY s.stage_order ASC, p.updated_at ASC
    ");
    $q->execute([$doc_inst_id]);
    $progress = $q->fetchAll();

    if (!$progress) return [];

    $stmtDate = $pdo->prepare("
        SELECT v.*, f.label
        FROM stage_date_values v
        JOIN stage_date_fields f ON f.id = v.field_id
        WHERE v.document_institution_stage_id=?
        ORDER BY f.sort_order ASC
    ");

    $stmtDoc = $pdo->prepare("
        SELECT v.*, f.label
        FROM stage_doc_values v
        LEFT JOIN stage_doc_fields f ON f.id = v.field_id
        WHERE v.document_institution_stage_id=?
        ORDER BY f.sort_order ASC
    ");

    foreach ($progress as &$p) {
        $stmtDate->execute([$p['id']]);
        $p['date_fields'] = $stmtDate->fetchAll();

        $stmtDoc->execute([$p['id']]);
        $p['doc_fields'] = $stmtDoc->fetchAll();
    }
    unset($p);

    return $progress;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Monitoring Proses Berkas</title>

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
                Monitoring Proses Berkas (Admin)
            </h3>

            <small class="text-muted">
                Monitoring proses berkas
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

<!-- ================= TABLE ================= -->
<div class="card card-custom">
<div class="card-header bg-dark text-white py-3">
    <i class="bi bi-table"></i> Daftar Berkas
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-hover align-middle">
<thead>
<tr>
    <th width="50">No</th>
    <th>No Berkas</th>
    <th>Asal</th>
    <th>Nama Objek</th>
    <th>Tanggal</th>
    <th>Status Bayar</th>
    <th>Lembaga</th>
    <th>User Input</th>
    <th width="100">Aksi</th>
</tr>
</thead>
<tbody>

<?php $no = $offset + 1; ?>
<?php foreach ($documents as $d): ?>
<?php $docInstitutions = $instMap[$d['id']] ?? []; ?>

<tr>
    <td><?= $no++; ?></td>
    <td><?= e($d['no_berkas']); ?></td>
    <td><?= e($d['source_name']); ?></td>
    <td><?= e($d['nama_objek']); ?></td>
    <td><?= date("d/m/Y", strtotime($d['tanggal_masuk'])); ?></td>
    <td><?= e($d['status_bayar']); ?></td>
    <td>
        <?= $docInstitutions
            ? e(implode(', ', array_column($docInstitutions, 'name')))
            : '<span class="text-muted">-</span>'; ?>
    </td>
    <td><?= e($d['username'] ?? '-'); ?></td>
    <td>
        <?php if ($docInstitutions): ?>
            <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal"
                    data-bs-target="#detail<?= $d['id']; ?>" title="Lihat">
                <i class="bi bi-eye"></i>
            </button>
        <?php else: ?>
            <span class="badge bg-secondary">Belum ada lembaga</span>
        <?php endif; ?>
    </td>
</tr>

<!-- ================= MODAL DETAIL ================= -->
<div class="modal fade" id="detail<?= $d['id']; ?>">
<div class="modal-dialog modal-xl">
<div class="modal-content">

<div class="modal-header">
    <h5 class="modal-title">Detail Proses — <?= e($d['no_berkas']); ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">

<?php foreach ($docInstitutions as $inst): ?>
<?php
    $docInst = get_doc_inst($pdo, $d['id'], $inst['institution_id']);
    $progress = $docInst ? get_progress_with_details($pdo, $docInst['id']) : [];
    $realisasi = get_realisasi_date($pdo, $d['id'], $inst['institution_id']);
?>

<h5 class="mt-3">🏛 <?= e($inst['name']); ?></h5>
<hr>

<?php if ($realisasi): ?>
<div class="alert alert-info">
    <b>Tanggal Realisasi:</b> <?= date("d/m/Y", strtotime($realisasi)); ?>
</div>
<?php else: ?>
<div class="alert alert-warning">
    <b>Tanggal Realisasi:</b> Belum diisi
</div>
<?php endif; ?>

<h6>Tahapan</h6>
<ul class="list-group mb-3">
<?php foreach (get_stages($pdo, $inst['institution_id']) as $st): ?>
    <li class="list-group-item"><?= e($st['stage_name']); ?></li>
<?php endforeach; ?>
</ul>

<?php if (!$progress): ?>
<div class="alert alert-secondary">Belum ada progres</div>
<?php else: ?>
<?php foreach ($progress as $p): ?>
<div class="card mb-3">
<div class="card-header">
    <b><?= e($p['stage_name']); ?></b>
    <span class="badge bg-primary"><?= e($p['status']); ?></span>
</div>
<div class="card-body">

<?php if ($p['notes']): ?>
<p><b>Catatan:</b><br><?= nl2br(e($p['notes'])); ?></p>
<?php endif; ?>

<?php if (!empty($p['doc_fields'])): ?>
<hr>
<b>Nomor Berkas:</b>
<ul>
<?php foreach ($p['doc_fields'] as $df): ?>
<li><?= e($df['label'] ?: 'Nomor Berkas'); ?> : <b><?= e($df['value']); ?></b></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if (!empty($p['date_fields'])): ?>
<hr>
<b>Detail Tanggal:</b>
<ul>
<?php foreach ($p['date_fields'] as $df): ?>
<li><?= e($df['label']); ?> :
<?= $df['date_value'] ? date("d/m/Y", strtotime($df['date_value'])) : '<i>Belum diisi</i>'; ?>
</li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

</div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php endforeach; ?>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
</div>

</div>
</div>
</div>

<?php endforeach; ?>

</tbody>
</table>
</div>

<!-- PAGINATION -->
<nav class="mt-4">
<ul class="pagination justify-content-center">
<?php for ($i=1; $i <= $totalPages; $i++): ?>
<li class="page-item <?= $i==$page?'active':'' ?>">
<a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
</li>
<?php endfor; ?>
</ul>
</nav>

</div>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
