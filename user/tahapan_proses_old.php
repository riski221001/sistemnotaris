<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

$user_id = $_SESSION['user_id'];

/* ============================================================
   PAGINATION
============================================================ */
$limit = 10;
$page  = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

/* ============================================================
   TOTAL DATA
============================================================ */
$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by = ?");
$total_stmt->execute([$user_id]);
$total_data = $total_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

/* ============================================================
   LOAD BERKAS USER
============================================================ */
$docs_stmt = $pdo->prepare("
    SELECT d.*, s.name AS source_name
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    WHERE d.created_by = ?
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$docs_stmt->execute([$user_id]);
$documents = $docs_stmt->fetchAll();

/* ============================================================
   AJAX: DETAIL TAHAPAN
============================================================ */
if (isset($_GET['get_stage_detail'])) {
    $stage_id = intval($_GET['get_stage_detail']);

    // Ambil aturan require_document_number
    $stage_stmt = $pdo->prepare("SELECT require_document_number FROM institution_stages WHERE id=?");
    $stage_stmt->execute([$stage_id]);
    $stage = $stage_stmt->fetch();

    // Ambil date fields
    $fields_stmt = $pdo->prepare("SELECT * FROM stage_date_fields WHERE stage_id=? ORDER BY sort_order ASC");
    $fields_stmt->execute([$stage_id]);
    $fields = $fields_stmt->fetchAll();

    echo json_encode([
        'require_docnum' => intval($stage['require_document_number']),
        'date_fields' => $fields
    ]);
    exit;
}

/* ============================================================
   DELETE PROGRESS
============================================================ */
if (isset($_GET['delete_progress'])) {
    csrf_check();

    $prog_id = intval($_GET['delete_progress']);

    // delete stage_date_values juga (cascade)
    $del = $pdo->prepare("DELETE FROM document_institution_stage_progress WHERE id=?");
    $del->execute([$prog_id]);

    header("Location: tahapan_proses.php?doc=".$_GET['doc']);
    exit;
}

/* ============================================================
   UPDATE PROGRESS (status & notes)
============================================================ */
if (isset($_POST['update_progress'])) {
    csrf_check();

    $prog_id = intval($_POST['progress_id']);
    $notes   = trim($_POST['notes']);
    $status  = trim($_POST['status']);

    $upd = $pdo->prepare("
        UPDATE document_institution_stage_progress
        SET notes=?, status=?, updated_at=NOW()
        WHERE id=?
    ");
    $upd->execute([$notes, $status, $prog_id]);

    header("Location: tahapan_proses.php?doc=".$_POST['document_id']);
    exit;
}

/* ============================================================
   DETAIL DOKUMEN DIPILIH
============================================================ */
$selected_doc = null;
$institution_id = null;
$stages = [];
$progress_list = [];
$doc_inst = null;

if (isset($_GET['doc'])) {

    $doc_id = intval($_GET['doc']);

    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id=? AND created_by=?");
    $stmt->execute([$doc_id, $user_id]);
    $selected_doc = $stmt->fetch();

    if ($selected_doc) {

        // Ambil lembaga dari kolom proses
        $inst = $pdo->prepare("SELECT * FROM institutions WHERE name=?");
        $inst->execute([$selected_doc['proses']]);
        $inst_data = $inst->fetch();

        if ($inst_data) {
            $institution_id = $inst_data['id'];

            // Ambil tahapan lembaga
            $stage_stmt = $pdo->prepare("
                SELECT * FROM institution_stages
                WHERE institution_id=?
                ORDER BY stage_order ASC
            ");
            $stage_stmt->execute([$institution_id]);
            $stages = $stage_stmt->fetchAll();

            // Ambil document_institution
            $doc_inst_stmt = $pdo->prepare("
                SELECT * FROM document_institutions
                WHERE document_id=? AND institution_id=?
            ");
            $doc_inst_stmt->execute([$doc_id, $institution_id]);
            $doc_inst = $doc_inst_stmt->fetch();

            if ($doc_inst) {
                $doc_inst_id = $doc_inst['id'];

                // Ambil progress list
                $progress_stmt = $pdo->prepare("
                    SELECT p.*, s.stage_name
                    FROM document_institution_stage_progress p
                    JOIN institution_stages s ON s.id = p.stage_id
                    WHERE p.document_institution_id=?
                    ORDER BY s.stage_order ASC
                ");
                $progress_stmt->execute([$doc_inst_id]);
                $progress_list = $progress_stmt->fetchAll();

                // Ambil date values untuk setiap progress
                $date_values_stmt = $pdo->prepare("
                    SELECT v.*, f.label
                    FROM stage_date_values v
                    JOIN stage_date_fields f ON f.id = v.field_id
                    WHERE v.document_institution_stage_id = ?
                    ORDER BY f.sort_order ASC
                ");

                foreach ($progress_list as &$prog) {
                    $date_values_stmt->execute([$prog['id']]);
                    $prog['date_fields'] = $date_values_stmt->fetchAll();
                }

            }
        }
    }
}

/* ============================================================
   SIMPAN / UPDATE TANGGAL REALISASI
============================================================ */
if (isset($_POST['set_realisasi'])) {
    csrf_check();

    $doc_id        = intval($_POST['document_id']);
    $inst_id       = intval($_POST['institution_id']);
    $real_date     = $_POST['realisasi_date'] ?: null;

    $check = $pdo->prepare("SELECT * FROM document_institutions WHERE document_id=? AND institution_id=?");
    $check->execute([$doc_id, $inst_id]);
    $doc_inst = $check->fetch();

    if (!$doc_inst) {
        $ins = $pdo->prepare("
            INSERT INTO document_institutions (document_id, institution_id, assigned_by, realisasi_date)
            VALUES (?, ?, ?, ?)
        ");
        $ins->execute([$doc_id, $inst_id, $user_id, $real_date]);
    } else {
        $upd = $pdo->prepare("UPDATE document_institutions SET realisasi_date=? WHERE id=?");
        $upd->execute([$real_date, $doc_inst['id']]);
    }

    header("Location: tahapan_proses.php?doc=".$doc_id);
    exit;
}

/* ============================================================
   EDIT TANGGAL REALISASI
============================================================ */
if (isset($_POST['edit_realisasi'])) {
    csrf_check();

    $doc_inst_id = intval($_POST['doc_inst_id']);
    $real_date   = $_POST['realisasi_date'] ?: null;

    $upd = $pdo->prepare("UPDATE document_institutions SET realisasi_date=? WHERE id=?");
    $upd->execute([$real_date, $doc_inst_id]);

    header("Location: tahapan_proses.php?doc=".$_POST['document_id']);
    exit;
}

/* ============================================================
   SIMPAN PROGRESS BARU (DENGAN DOCNUM & DATE FIELD)
============================================================ */
if (isset($_POST['save_progress'])) {
    csrf_check();

    $doc_id        = intval($_POST['document_id']);
    $institution_id = intval($_POST['institution_id']);
    $stage_id       = intval($_POST['stage_id']);
    $notes          = trim($_POST['notes']);
    $document_number = $_POST['document_number'] ?? null;

    /* --------------------------
       PASTIKAN ADA doc_inst
    ---------------------------*/
    $check = $pdo->prepare("
        SELECT * FROM document_institutions
        WHERE document_id=? AND institution_id=?
    ");
    $check->execute([$doc_id, $institution_id]);
    $doc_inst = $check->fetch();

    if (!$doc_inst) {
        $ins = $pdo->prepare("
            INSERT INTO document_institutions (document_id, institution_id, assigned_by)
            VALUES (?, ?, ?)
        ");
        $ins->execute([$doc_id, $institution_id, $user_id]);
        $doc_inst_id = $pdo->lastInsertId();
    } else {
        $doc_inst_id = $doc_inst['id'];
    }

    /* ------------------------------
       INSERT PROGRESS STAGE
    ------------------------------*/
    $insert = $pdo->prepare("
        INSERT INTO document_institution_stage_progress
        (document_institution_id, stage_id, status, updated_by, notes, updated_at)
        VALUES (?, ?, 'completed', ?, ?, NOW())
    ");
    $insert->execute([$doc_inst_id, $stage_id, $user_id, $notes]);

    $progress_id = $pdo->lastInsertId();

    /* ------------------------------
       SIMPAN NOMOR BERKAS (JIKA ADA)
       BUAT kolom document_number jika BELUM ADA
    ------------------------------*/
    if ($document_number !== "") {
    $upd = $pdo->prepare("
        UPDATE document_institution_stage_progress
        SET document_number=?
        WHERE id=?
    ");
    $upd->execute([$document_number, $progress_id]);
}

    /* ---------------------------------
       SIMPAN DATE FIELD KE stage_date_values
    ----------------------------------*/
    $field_stmt = $pdo->prepare("SELECT * FROM stage_date_fields WHERE stage_id=?");
    $field_stmt->execute([$stage_id]);
    $date_fields = $field_stmt->fetchAll();

    foreach ($date_fields as $df) {
        $input_name = "date_field_" . $df['id'];
        $value = $_POST[$input_name] ?? null;

        $ins = $pdo->prepare("
            INSERT INTO stage_date_values (document_institution_stage_id, field_id, date_value)
            VALUES (?, ?, ?)
        ");
        $ins->execute([$progress_id, $df['id'], $value]);
    }

    header("Location: tahapan_proses.php?doc=".$doc_id);
    exit;
}

/* ============================================================
   LIST INSTITUSI (untuk modal edit)
============================================================ */
$institutions = $pdo->query("SELECT * FROM institutions ORDER BY name")->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Tahapan Proses Berkas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

    <h3>Tahapan Proses Berkas</h3>
    <a href="dashboard.php" class="btn btn-secondary mb-3">Kembali</a>

    <!-- LIST BERKAS -->
    <div class="card mb-4">
        <div class="card-header">Daftar Berkas Anda</div>
        <div class="card-body">

            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th width="50">No</th>
                        <th>No Berkas</th>
                        <th>Nama Objek</th>
                        <th>Tanggal</th>
                        <th>Status Bayar</th>
                        <th>Asal</th>
                        <th>Proses</th>
                        <th width="200">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php $no = $offset + 1; ?>
                <?php foreach($documents as $d): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= e($d['no_berkas']); ?></td>
                    <td><?= e($d['nama_objek']); ?></td>
                    <td><?= date("d/m/Y", strtotime($d['tanggal_masuk'])); ?></td>
                    <td><?= e($d['status_bayar']); ?></td>
                    <td><?= e($d['source_name']); ?></td>
                    <td><?= e($d['proses']); ?></td>

                    <td>
                        <a href="?doc=<?= $d['id']; ?>" class="btn btn-info btn-sm">Proses</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <nav>
                <ul class="pagination">
                    <?php for ($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?= ($i==$page?'active':'') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

    <!-- DETAIL PROGRESS -->
    <?php if ($selected_doc): ?>
    <div class="card mb-5">
        <div class="card-header bg-info text-white">
            Proses Tahapan — <?= e($selected_doc['no_berkas']); ?>
        </div>

        <div class="card-body">

            <h5>Lembaga: <?= e($selected_doc['proses']); ?></h5>
            <hr>

            <!-- Tanggal Realisasi -->
            <?php if ($doc_inst && $doc_inst['realisasi_date']): ?>

                <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div>
                        <b>Tanggal Realisasi:</b> 
                        <?= date("d/m/Y", strtotime($doc_inst['realisasi_date'])); ?>
                    </div>

                    <button class="btn btn-warning btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#editRealisasi<?= $doc_inst['id']; ?>">
                        Edit
                    </button>
                </div>

            <?php else: ?>

                <form method="POST" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="set_realisasi" value="1">
                    <input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">
                    <input type="hidden" name="institution_id" value="<?= $institution_id; ?>">

                    <label>Tanggal Realisasi (Opsional)</label>
                    <input type="date" name="realisasi_date" class="form-control mb-3">

                    <button class="btn btn-primary">Simpan Tanggal</button>
                </form>

            <?php endif; ?>


            <!-- FORM INPUT PROGRESS BARU -->
            <form method="POST" class="mb-4">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">
                <input type="hidden" name="institution_id" value="<?= $institution_id; ?>">

                <label>Pilih Tahapan</label>
                <select name="stage_id" id="stage_select" class="form-control mb-3" required>
                    <option value="">-- pilih tahapan --</option>
                    <?php foreach($stages as $s): ?>
                        <option value="<?= $s['id']; ?>"><?= e($s['stage_name']); ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- FIELD DINAMIS -->
                <div id="dynamic_stage_fields"></div>

                <label>Catatan</label>
                <textarea name="notes" class="form-control mb-3"></textarea>

                <button name="save_progress" class="btn btn-primary">Tambah Progres</button>
            </form>

            <!-- RIWAYAT PROGRES -->
            <h5>Riwayat Progres</h5>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Tahapan</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th>Catatan</th>
                        <th width="150">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach($progress_list as $p): ?>
                    <tr>
                        <td><?= e($p['stage_name']); ?></td>
                        <td><?= e($p['status']); ?></td>
                        <td><?= e($p['updated_at']); ?></td>
                        <td>
                        <?= nl2br(e($p['notes'])); ?>

                        <?php if (!empty($p['date_fields'])): ?>
                            <hr>
                            <div>
                                <b>Detail Tanggal:</b>
                                <ul class="mb-0">
                                    <?php foreach ($p['date_fields'] as $df): ?>
                                        <li>
                                            <?= e($df['label']); ?> :
                                            <?php if ($df['date_value']): ?>
                                                <?= date("d/m/Y", strtotime($df['date_value'])); ?>
                                            <?php else: ?>
                                                <i class="text-muted">Belum diisi</i>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </td>


                        <td>
                            <button class="btn btn-warning btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editProgress<?= $p['id']; ?>">
                                Edit
                            </button>

                            <a href="?delete_progress=<?= $p['id']; ?>&doc=<?= $selected_doc['id']; ?>&csrf_token=<?= $_SESSION['csrf_token']; ?>"
                               onclick="return confirm('Hapus progres ini?')"
                               class="btn btn-danger btn-sm">
                               Hapus
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        </div>
    </div>
    <?php endif; ?>

</div>


<!-- MODAL EDIT PROGRESS -->
<?php foreach($progress_list as $p): ?>
<div class="modal fade" id="editProgress<?= $p['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Edit Progres Tahapan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="progress_id" value="<?= $p['id']; ?>">
                <input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">

                <label>Status</label>
                <select name="status" class="form-control mb-3">
                    <option value="completed" <?= $p['status']=="completed"?'selected':'' ?>>Completed</option>
                    <option value="pending"   <?= $p['status']=="pending"?'selected':'' ?>>Pending</option>
                    <option value="rejected"  <?= $p['status']=="rejected"?'selected':'' ?>>Rejected</option>
                </select>

                <label>Catatan</label>
                <textarea name="notes" class="form-control" rows="4"><?= e($p['notes']); ?></textarea>

            </div>

            <div class="modal-footer">
                <button name="update_progress" class="btn btn-success">Simpan Perubahan</button>
            </div>

        </form>
    </div>
</div>
<?php endforeach; ?>


<!-- MODAL EDIT TANGGAL REALISASI -->
<?php if ($doc_inst): ?>
<div class="modal fade" id="editRealisasi<?= $doc_inst['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Edit Tanggal Realisasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="edit_realisasi" value="1">
                <input type="hidden" name="doc_inst_id" value="<?= $doc_inst['id']; ?>">
                <input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">

                <label>Tanggal Realisasi</label>
                <input type="date" name="realisasi_date"
                       value="<?= $doc_inst['realisasi_date'] ?>"
                       class="form-control mb-3">
            </div>

            <div class="modal-footer">
                <button class="btn btn-success">Simpan Perubahan</button>
            </div>

        </form>
    </div>
</div>
<?php endif; ?>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AJAX Dynamic Stage Field -->
<script>
document.getElementById('stage_select').addEventListener('change', function () {

    let stageID = this.value;

    if (!stageID) {
        document.getElementById('dynamic_stage_fields').innerHTML = "";
        return;
    }

    fetch("tahapan_proses.php?get_stage_detail=" + stageID)
        .then(res => res.json())
        .then(data => {

            let html = "";

            // INPUT NOMOR BERKAS
            if (data.require_docnum == 1) {
                html += `
                    <label>Nomor Berkas Tahapan</label>
                    <input type="text" name="document_number" class="form-control mb-3" required>
                `;
            }

            // DATE FIELDS
            if (data.date_fields.length > 0) {
                html += `<h6>Input Tanggal Tahapan</h6>`;
                data.date_fields.forEach(f => {
                    html += `
                        <div class="mb-2">
                            <label>${f.label} ${f.is_required == 1 ? "(wajib)" : ""}</label>
                            <input type="date" name="date_field_${f.id}" class="form-control" ${f.is_required == 1 ? "required" : ""}>
                        </div>
                    `;
                });
            }

            document.getElementById('dynamic_stage_fields').innerHTML = html;
        });
});
</script>

</body>
</html>
