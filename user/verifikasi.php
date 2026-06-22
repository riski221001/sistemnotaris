<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

$userId = $_SESSION['user_id'];

/* ============================================================
   PAGINATION
============================================================ */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

/* ============================================================
   HITUNG TOTAL BERKAS YANG BOLEH DIVERIFIKASI USER
============================================================ */
$countStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT d.id)
    FROM documents d
    JOIN file_verifications fv 
        ON fv.source_type_id = d.source_type_id
       AND fv.verified_by = ?
");
$countStmt->execute([$userId]);
$totalData  = $countStmt->fetchColumn();
$totalPages = ceil($totalData / $limit);

/* ============================================================
   AMBIL LIST BERKAS
============================================================ */
$docsStmt = $pdo->prepare("
    SELECT DISTINCT
        d.id,
        d.no_berkas,
        s.name AS source_name,
        COUNT(fv.id) AS total_rule,
        SUM(CASE WHEN dv.status = 'ACCEPT' THEN 1 ELSE 0 END) AS accepted
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    JOIN file_verifications fv
        ON fv.source_type_id = d.source_type_id
       AND fv.verified_by = ?
    LEFT JOIN document_verifications dv
        ON dv.document_id = d.id
       AND dv.file_verification_id = fv.id
    GROUP BY d.id
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$docsStmt->execute([$userId]);
$documents = $docsStmt->fetchAll();

/* ============================================================
   DETAIL VERIFIKASI
============================================================ */
$selectedDoc = null;
$rules = [];

if (isset($_GET['document_id'])) {
    $docId = intval($_GET['document_id']);

    $stmt = $pdo->prepare("
        SELECT d.*
        FROM documents d
        JOIN file_verifications fv
            ON fv.source_type_id = d.source_type_id
           AND fv.verified_by = ?
        WHERE d.id = ?
    ");
    $stmt->execute([$userId, $docId]);
    $selectedDoc = $stmt->fetch();

    if ($selectedDoc) {
        $stmt = $pdo->prepare("
            SELECT fv.id, fv.document_name, dv.status, dv.reject_reason
            FROM file_verifications fv
            LEFT JOIN document_verifications dv
                ON dv.file_verification_id = fv.id
               AND dv.document_id = ?
            WHERE fv.source_type_id = ?
              AND fv.verified_by = ?
        ");
        $stmt->execute([$docId, $selectedDoc['source_type_id'], $userId]);
        $rules = $stmt->fetchAll();
    }
}

/* ============================================================
   PROSES ACCEPT / REJECT
============================================================ */
if (isset($_POST['verify'])) {
    csrf_check();

    $docId  = intval($_POST['document_id']);
    $ruleId = intval($_POST['rule_id']);
    $status = $_POST['status'];
    $reason = trim($_POST['reason']);

    if ($status === 'REJECT' && $reason === '') {
        die("Alasan reject wajib diisi");
    }

    $check = $pdo->prepare("
        SELECT id FROM document_verifications
        WHERE document_id=? AND file_verification_id=?
    ");
    $check->execute([$docId, $ruleId]);

    if ($check->fetch()) {
        $stmt = $pdo->prepare("
            UPDATE document_verifications
            SET status=?, reject_reason=?, verified_by=?, verified_at=NOW()
            WHERE document_id=? AND file_verification_id=?
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO document_verifications
            (status, reject_reason, verified_by, verified_at, document_id, file_verification_id)
            VALUES (?, ?, ?, NOW(), ?, ?)
        ");
    }

    $stmt->execute([
        $status,
        $status === 'REJECT' ? $reason : null,
        $userId,
        $docId,
        $ruleId
    ]);

    header("Location: verifikasi.php?document_id=$docId&page=$page");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verifikasi Berkas - User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Verifikasi Berkas</h3>
            <small class="text-muted">Pantau status verifikasi berkas Anda</small>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Daftar Berkas Anda
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="50">No</th>
                        <th>No Berkas</th>
                        <th>Asal Berkas</th>
                        <th>Status</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = $offset + 1; ?>
                <?php foreach ($documents as $d): ?>
                    <?php
                        if ($d['accepted'] == 0) {
                            $status = "<span class='badge bg-secondary'>BELUM</span>";
                        } elseif ($d['accepted'] < $d['total_rule']) {
                            $status = "<span class='badge bg-warning text-dark'>SEBAGIAN</span>";
                        } else {
                            $status = "<span class='badge bg-success'>SELESAI</span>";
                        }
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= e($d['no_berkas']); ?></td>
                        <td><?= e($d['source_name']); ?></td>
                        <td><?= $status ?></td>
                        <td>
                            <a href="?document_id=<?= $d['id']; ?>&page=<?= $page; ?>"
                               class="btn btn-primary btn-sm">
                               <i class="bi bi-check2-circle"></i> Verifikasi
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i=1; $i<=$totalPages; $i++): ?>
                        <li class="page-item <?= ($i==$page?'active':'') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    </div>

<!-- =========================
     DETAIL VERIFIKASI
========================= -->
<?php if ($selectedDoc): ?>
<hr class="my-5">
<h5>Detail Verifikasi: <?= e($selectedDoc['no_berkas']); ?></h5>

<table class="table table-bordered">
<thead class="table-dark">
<tr>
    <th width="50">No</th>
    <th>Dokumen</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>
</thead>
<tbody>
<?php $no_detail = 1; ?>
<?php foreach ($rules as $r): ?>
<tr>
    <td><?= $no_detail++; ?></td>
    <td><?= e($r['document_name']); ?></td>
    <td>
        <span class="badge bg-<?= 
            $r['status']=='ACCEPT'?'success':
            ($r['status']=='REJECT'?'danger':'secondary') ?>">
            <?= $r['status'] ?? 'PENDING'; ?>
        </span>
        <?php if ($r['status']=='REJECT'): ?>
            <br><small><?= e($r['reject_reason']); ?></small>
        <?php endif; ?>
    </td>
    <td>
        <form method="POST" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="verify" value="1">
            <input type="hidden" name="document_id" value="<?= $selectedDoc['id']; ?>">
            <input type="hidden" name="rule_id" value="<?= $r['id']; ?>">
            <input type="hidden" name="status" value="ACCEPT">
            <button class="btn btn-success btn-sm">Accept</button>
        </form>

        <button class="btn btn-danger btn-sm"
                data-bs-toggle="modal"
                data-bs-target="#reject<?= $r['id']; ?>">
            Reject
        </button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

</div>

<!-- MODAL REJECT -->
<?php foreach ($rules as $r): ?>
<div class="modal fade" id="reject<?= $r['id']; ?>">
<div class="modal-dialog">
<form method="POST" class="modal-content">
<div class="modal-header">
    <h5>Alasan Reject</h5>
    <button class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
    <input type="hidden" name="verify" value="1">
    <input type="hidden" name="document_id" value="<?= $selectedDoc['id']; ?>">
    <input type="hidden" name="rule_id" value="<?= $r['id']; ?>">
    <input type="hidden" name="status" value="REJECT">
    <textarea name="reason" class="form-control" required></textarea>
</div>
<div class="modal-footer">
    <button class="btn btn-danger">Reject</button>
</div>
</form>
</div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
