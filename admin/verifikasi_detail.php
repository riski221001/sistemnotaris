<?php
require_once "../config.php";
require_login();
require_admin();

if (!isset($_GET['document_id'])) {
    die("Dokumen tidak ditemukan");
}

$docId = intval($_GET['document_id']);

/* ============================================================
   AMBIL DATA DOKUMEN
============================================================ */
$docStmt = $pdo->prepare("
    SELECT d.*, s.name AS source_name
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    WHERE d.id = ?
");
$docStmt->execute([$docId]);
$document = $docStmt->fetch();

if (!$document) {
    die("Dokumen tidak ditemukan");
}

/* ============================================================
   AMBIL DETAIL VERIFIKASI
============================================================ */
$rulesStmt = $pdo->prepare("
    SELECT 
        fv.document_name,
        dv.status,
        dv.reject_reason,
        u.name AS verified_by,
        dv.verified_at
    FROM file_verifications fv
    LEFT JOIN document_verifications dv
        ON dv.file_verification_id = fv.id
       AND dv.document_id = ?
    LEFT JOIN users u
        ON u.id = dv.verified_by
    WHERE fv.source_type_id = ?
    ORDER BY fv.id ASC
");

$rulesStmt->execute([$docId, $document['source_type_id']]);
$rules = $rulesStmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Detail Verifikasi Berkas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Detail Verifikasi Berkas</h3>
            <small class="text-muted">Rincian verifikasi dokumen</small>
        </div>
        <a href="daftar_berkas.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body">
            <p><b>No Berkas:</b> <?= e($document['no_berkas']); ?></p>
            <p><b>Asal Berkas:</b> <?= e($document['source_name']); ?></p>
            <p><b>Nama Pemohon:</b> <?= e($document['nama_pemohon']); ?></p>
            <p class="mb-0"><b>Nama Objek:</b> <?= e($document['nama_objek']); ?></p>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Detail Dokumen
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="50">No</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th>Alasan Reject</th>
                        <th>Diverifikasi Oleh</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
        <?php $no = 1; ?>
        <?php foreach ($rules as $r): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= e($r['document_name']); ?></td>
                <td>
                    <span class="badge bg-<?=
                        $r['status']=='ACCEPT'?'success':
                        ($r['status']=='REJECT'?'danger':'secondary')
                    ?>">
                        <?= $r['status'] ?? 'PENDING'; ?>
                    </span>
                </td>
                <td><?= e($r['reject_reason'] ?: '-'); ?></td>
                <td><?= e($r['verified_by'] ?: '-'); ?></td>
                <td>
                    <?= $r['verified_at']
                        ? date("d/m/Y H:i", strtotime($r['verified_at']))
                        : '-' ?>
                </td>
            </tr>
        <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
