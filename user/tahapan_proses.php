<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();
$user_id = $_SESSION['user_id'];

// ------------------------- SEARCH FILTER -------------------------
$keyword = trim($_GET['q'] ?? '');

$where  = '';
$params = [];

if ($keyword !== '') {
    $where = "WHERE CONCAT_WS(' ',
        d.no_berkas,
        d.nama_pemohon,
        d.nama_objek,
        d.lokasi,
        u.name
    ) LIKE :q";
    
    $params[':q'] = "%{$keyword}%";
}



// ------------------------- Pagination -------------------------
$limit = 10;
$page  = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// ------------------------- Total Data -------------------------
$total_sql = "
    SELECT COUNT(*)
    FROM documents d
    JOIN users u ON u.id = d.created_by
    $where
";

$total_stmt = $pdo->prepare($total_sql);
$total_stmt->execute($params);
$total_data = $total_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

// ------------------------- Load Documents -------------------------
$sql = "
    SELECT 
        d.*,
        s.name AS source_name,
        u.name AS user_input
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    JOIN users u ON u.id = d.created_by
    $where
    ORDER BY d.id DESC
    LIMIT :limit OFFSET :offset
";

$docs_stmt = $pdo->prepare($sql);

foreach ($params as $k => $v) {
    $docs_stmt->bindValue($k, $v, PDO::PARAM_STR);
}

$docs_stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$docs_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$docs_stmt->execute();
$documents = $docs_stmt->fetchAll();


// ------------------------- Map Lembaga per Dokumen -------------------------
$inst_map = [];

$inst_q = $pdo->query("
    SELECT di.document_id, i.name
    FROM document_institutions di
    JOIN institutions i ON i.id = di.institution_id
");

foreach ($inst_q as $row) {
    $inst_map[$row['document_id']][] = $row['name'];
}


// ------------------------- AJAX: Stage Detail -------------------------
if (isset($_GET['get_stage_detail'])) {
    $stage_id = intval($_GET['get_stage_detail']);

    // require_document_number
    $stage_stmt = $pdo->prepare("SELECT require_document_number FROM institution_stages WHERE id=?");
    $stage_stmt->execute([$stage_id]);
    $stage = $stage_stmt->fetch();

    // date fields
    $fields_stmt = $pdo->prepare("SELECT * FROM stage_date_fields WHERE stage_id=? ORDER BY sort_order ASC");
    $fields_stmt->execute([$stage_id]);
    $fields = $fields_stmt->fetchAll();

    // doc fields (nomor berkas)
    $doc_fields_stmt = $pdo->prepare("SELECT * FROM stage_doc_fields WHERE stage_id=? ORDER BY sort_order ASC");
    $doc_fields_stmt->execute([$stage_id]);
    $doc_fields = $doc_fields_stmt->fetchAll();

    echo json_encode([
        'require_docnum' => intval($stage['require_document_number'] ?? 0),
        'date_fields' => $fields,
        'doc_fields' => $doc_fields
    ]);
    exit;
}

// ------------------------- Delete Progress -------------------------
if (isset($_GET['delete_progress'])) {
    csrf_check();
    $prog_id = intval($_GET['delete_progress']);

    // delete progress (cascade should remove stage_date_values and stage_doc_values if FK defined)
    $del = $pdo->prepare("DELETE FROM document_institution_stage_progress WHERE id=?");
    $del->execute([$prog_id]);

    header("Location: tahapan_proses.php?doc=" . intval($_GET['doc']));
    exit;
}

// ------------------------- Update Progress (status, notes, dates, docs) -------------------------
if (isset($_POST['update_progress'])) {
    csrf_check();

    $prog_id = intval($_POST['progress_id']);
    $notes   = trim($_POST['notes']);
    $status  = trim($_POST['status'] ?? 'completed');

    // update main row
    $upd = $pdo->prepare("
        UPDATE document_institution_stage_progress
        SET notes=?, status=?, updated_at=NOW()
        WHERE id=?
    ");
    $upd->execute([$notes, $status, $prog_id]);

    // ---- Re-save date fields: delete existing then insert new values ----
    $pdo->prepare("DELETE FROM stage_date_values WHERE document_institution_stage_id=?")->execute([$prog_id]);

    // we don't know which date field ids posted; scan POST keys for date_field_{id}
    foreach ($_POST as $k => $v) {
        if (strpos($k, 'date_field_') === 0) {
            $field_id = intval(substr($k, strlen('date_field_')));
            $date_val = $v ?: null;
            $ins = $pdo->prepare("
                INSERT INTO stage_date_values (document_institution_stage_id, field_id, date_value)
                VALUES (?, ?, ?)
            ");
            $ins->execute([$prog_id, $field_id, $date_val]);
        }
    }

    // ---- Re-save doc fields (nomor berkas): delete existing then insert new values ----
    $pdo->prepare("DELETE FROM stage_doc_values WHERE document_institution_stage_id=?")->execute([$prog_id]);

    foreach ($_POST as $k => $v) {
        if (strpos($k, 'doc_field_') === 0) {
            $field_id = intval(substr($k, strlen('doc_field_')));
            $val = trim($v) !== '' ? trim($v) : null;
            $ins = $pdo->prepare("
                INSERT INTO stage_doc_values (document_institution_stage_id, field_id, value)
                VALUES (?, ?, ?)
            ");
            $ins->execute([$prog_id, $field_id, $val]);
        }
    }

    header("Location: tahapan_proses.php?doc=" . intval($_POST['document_id']));
    exit;
}

// ------------------------- Detail Dokumen Dipilih -------------------------
$selected_doc = null;
$institution_id = isset($_GET['inst']) ? intval($_GET['inst']) : null;
$stages = [];
$progress_list = [];
$doc_inst = null;

if (isset($_GET['doc'])) {
    $doc_id = intval($_GET['doc']);

    $stmt = $pdo->prepare("SELECT * FROM documents WHERE id=?");
    $stmt->execute([$doc_id]);
    $selected_doc = $stmt->fetch();

    if ($selected_doc) {
        // Ambil SEMUA lembaga milik dokumen
        $inst_stmt = $pdo->prepare("
            SELECT di.*, i.name AS institution_name
            FROM document_institutions di
            JOIN institutions i ON i.id = di.institution_id
            WHERE di.document_id = ?
        ");
        $inst_stmt->execute([$doc_id]);
        $doc_institutions = $inst_stmt->fetchAll();
            
            if ($institution_id) {
            
                // ===============================
                // LOAD TAHAPAN LEMBAGA TERPILIH
                // ===============================
                $stage_stmt = $pdo->prepare("
                    SELECT *
                    FROM institution_stages
                    WHERE institution_id = ?
                    ORDER BY stage_order ASC
                ");
                $stage_stmt->execute([$institution_id]);
                $stages = $stage_stmt->fetchAll();
            
                // ===============================
                // LOAD document_institution
                // ===============================
                $doc_inst_stmt = $pdo->prepare("
                    SELECT *
                    FROM document_institutions
                    WHERE document_id = ? AND institution_id = ?
                ");
                $doc_inst_stmt->execute([$doc_id, $institution_id]);
                $doc_inst = $doc_inst_stmt->fetch();
            }


            if ($doc_inst) {
                $doc_inst_id = $doc_inst['id'];

                // progress list
                $progress_stmt = $pdo->prepare("
                    SELECT p.*, s.stage_name
                    FROM document_institution_stage_progress p
                    JOIN institution_stages s ON s.id = p.stage_id
                    WHERE p.document_institution_id=?
                    ORDER BY s.stage_order ASC, p.updated_at ASC
                ");
                $progress_stmt->execute([$doc_inst_id]);
                $progress_list = $progress_stmt->fetchAll();

                // load date values for each progress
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
                unset($prog);

                // load doc values for each progress (nomor berkas)
                $doc_values_stmt = $pdo->prepare("
                    SELECT v.*, f.label
                    FROM stage_doc_values v
                    LEFT JOIN stage_doc_fields f ON f.id = v.field_id
                    WHERE v.document_institution_stage_id = ?
                    ORDER BY f.sort_order ASC
                ");

                foreach ($progress_list as &$prog) {
                    $doc_values_stmt->execute([$prog['id']]);
                    $prog['doc_fields'] = $doc_values_stmt->fetchAll();
                }
                unset($prog);
            }
        }
    }


// ------------------------- Set / Update Tanggal Realisasi -------------------------
if (isset($_POST['set_realisasi'])) {
    csrf_check();

    $doc_id  = intval($_POST['document_id']);
    $inst_id = intval($_POST['institution_id']);
    $real_date = $_POST['realisasi_date'] ?: null;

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

    header("Location: tahapan_proses.php?doc=" . intval($doc_id));
    exit;
}

// ------------------------- Edit Realisasi -------------------------
if (isset($_POST['edit_realisasi'])) {
    csrf_check();

    $doc_inst_id = intval($_POST['doc_inst_id']);
    $real_date = $_POST['realisasi_date'] ?: null;
    $doc_id = intval($_POST['document_id']);

    $upd = $pdo->prepare("
        UPDATE document_institutions
        SET realisasi_date=?
        WHERE id=?
    ");
    $upd->execute([$real_date, $doc_inst_id]);

    header("Location: tahapan_proses.php?doc=" . $doc_id);
    exit;
}


// ------------------------- Save New Progress (with date fields & doc fields) -------------------------
if (isset($_POST['save_progress'])) {
    csrf_check();

    $doc_id         = intval($_POST['document_id']);
    $institution_id = intval($_POST['institution_id']);
    $stage_id       = intval($_POST['stage_id']);
    $notes          = trim($_POST['notes']);

    // ensure document_institution exists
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

    // insert progress
    $insert = $pdo->prepare("
        INSERT INTO document_institution_stage_progress
        (document_institution_id, stage_id, status, updated_by, notes, updated_at)
        VALUES (?, ?, 'completed', ?, ?, NOW())
    ");
    $insert->execute([$doc_inst_id, $stage_id, $user_id, $notes]);
    $progress_id = $pdo->lastInsertId();

    // save date fields (scan POST keys for date_field_{id})
    foreach ($_POST as $k => $v) {
        if (strpos($k, 'date_field_') === 0) {
            $field_id = intval(substr($k, strlen('date_field_')));
            $date_val = $v ?: null;
            $ins = $pdo->prepare("
                INSERT INTO stage_date_values (document_institution_stage_id, field_id, date_value)
                VALUES (?, ?, ?)
            ");
            $ins->execute([$progress_id, $field_id, $date_val]);
        }
    }

    // save doc fields (nomor berkas). There are two possibilities:
    // - fields defined in stage_doc_fields (inputs named doc_field_{id})
    // - default single field named doc_field_default

    // ------------------------------------------------------------
// Ensure doc field exists if stage requires document number
// ------------------------------------------------------------
$check_req = $pdo->prepare("SELECT require_document_number FROM institution_stages WHERE id=?");
$check_req->execute([$stage_id]);
$requires_docnum = $check_req->fetchColumn();

$existing_field = null;

if ($requires_docnum == 1) {
    // Cek apakah stage_doc_fields sudah ada untuk stage ini
    $check_field = $pdo->prepare("SELECT id FROM stage_doc_fields WHERE stage_id=? ORDER BY id LIMIT 1");
    $check_field->execute([$stage_id]);
    $existing_field = $check_field->fetchColumn();

    // Jika belum ada → buat 1 default field
    if (!$existing_field) {
        $ins_default = $pdo->prepare("
            INSERT INTO stage_doc_fields (stage_id, label, sort_order)
            VALUES (?, 'Nomor Berkas', 0)
        ");
        $ins_default->execute([$stage_id]);

        $existing_field = $pdo->lastInsertId();
    }
}

    foreach ($_POST as $k => $v) {
        if (strpos($k, 'doc_field_') === 0) {
            $suffix = substr($k, strlen('doc_field_'));
            if ($suffix === 'default') {
                $val = trim($v) !== '' ? trim($v) : null;

                // use the auto-created default field
                $pdo->prepare("
                    INSERT INTO stage_doc_values (document_institution_stage_id, field_id, value)
                    VALUES (?, ?, ?)
                ")->execute([$progress_id, $existing_field, $val]);


            } else {
                $field_id = intval($suffix);
                $val = trim($v) !== '' ? trim($v) : null;
                $pdo->prepare("
                    INSERT INTO stage_doc_values (document_institution_stage_id, field_id, value)
                    VALUES (?, ?, ?)
                ")->execute([$progress_id, $field_id, $val]);
            }
        }
    }

    header("Location: tahapan_proses.php?doc=" . intval($doc_id));
    exit;
}

// ------------------------- List institutions for edit modal -------------------------
$institutions = $pdo->query("SELECT * FROM institutions ORDER BY name")->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Tahapan Proses Berkas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">
    
    <div class="topbar d-flex justify-content-between align-items-center">
        <div>
            <h3 class="page-title">Tahapan Proses Berkas</h3>
            <small class="text-muted">Kelola tahapan dan progres berkas</small>
        </div>
    </div>
    
    <form method="GET" class="row g-2 mb-3">
    <div class="col-md-10">
        <input 
            type="text" 
            name="q" 
            class="form-control" 
            placeholder="Cari no berkas, nama pemohon, lokasi, nama objek, user input..."
            value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>"
        >
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100">Cari</button>
    </div>
</form>


    <!-- Documents list -->
    <div class="card card-custom mb-4">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Daftar Berkas Anda
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="50">No</th>
                        <th>No Berkas</th>
                        <th>Nama Pemohon</th>
                        <th>Lokasi</th>
                        <th>Nama Objek</th>
                        <th>Tanggal</th>
                        <th>Status Bayar</th>
                        <th>Asal</th>
                        <th>Proses</th>
                        <th>User Input</th>
                        <th width="200">Aksi</th>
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
                    <td><?= e($d['nama_objek']); ?></td>
                    <td><?= $d['tanggal_masuk'] ? date("d/m/Y", strtotime($d['tanggal_masuk'])) : '-'; ?></td>
                    <td><?= e($d['status_bayar']); ?></td>
                    <td><?= e($d['source_name']); ?></td>
                    <td>
                        <?= isset($inst_map[$d['id']])
                            ? e(implode(', ', $inst_map[$d['id']]))
                            : '<span class="text-muted">-</span>'; ?>
                    </td>
                    <td><?= e($d['user_input']); ?></td>


                    <td>
                        <a href="?doc=<?= $d['id']; ?>" class="btn btn-info btn-sm">Proses</a>
                    </td>
                </tr>

                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Pagination -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for ($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?= ($i==$page?'active':'') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

    <!-- Detail progress -->
    <?php if ($selected_doc): ?>
    <div class="card mb-5">
        <div class="card-header bg-info text-white">
            Proses Tahapan — 
            <?= e($selected_doc['no_berkas']); ?> —
            <?= e($selected_doc['nama_pemohon']); ?> —
            <?= e($selected_doc['lokasi']); ?>
        </div>

        <div class="card-body">
            <h5>Pilih Lembaga</h5>
            <div class="mb-3">
                <?php foreach ($doc_institutions as $di): ?>
                    <a href="?doc=<?= $selected_doc['id']; ?>&inst=<?= $di['institution_id']; ?>"
                       class="btn btn-sm <?= ($institution_id == $di['institution_id'] ? 'btn-primary' : 'btn-outline-primary'); ?>">
                        <?= e($di['institution_name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <hr>

            <hr>

            <!-- Realisasi date -->
            <?php if ($doc_inst && $doc_inst['realisasi_date']): ?>
                <div class="alert alert-info d-flex justify-content-between align-items-center">
                    <div><b>Tanggal Realisasi:</b> <?= date("d/m/Y", strtotime($doc_inst['realisasi_date'])); ?></div>
                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editRealisasi<?= $doc_inst['id']; ?>">Edit</button>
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

            <!-- Trigger modal New Progress -->
            <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalTambahProgress">
                <i class="bi bi-plus-circle"></i> Tambah Progres
            </button>

            <!-- Modal New Progress -->
            <div class="modal fade" id="modalTambahProgress" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <form method="POST" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Tambah Progres Baru</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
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

                            <div id="dynamic_stage_fields"></div>

                            <label>Catatan</label>
                            <textarea name="notes" class="form-control mb-3"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            <button name="save_progress" class="btn btn-primary">Simpan Progres</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Progress history -->
            <h5>Riwayat Progres</h5>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Tahapan</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th>Catatan & Detail</th>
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

                            <?php if (!empty($p['doc_fields'])): ?>
                                <hr>
                                <div><b>Nomor Berkas:</b>
                                    <ul class="mb-0">
                                    <?php foreach ($p['doc_fields'] as $df): ?>
                                        <li><?= e($df['label'] ?: 'Nomor Berkas'); ?> : <?= e($df['value']); ?></li>
                                    <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($p['date_fields'])): ?>
                                <hr>
                                <div><b>Detail Tanggal:</b>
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
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editProgress<?= $p['id']; ?>">Edit</button>
                            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteProgress<?= $p['id']; ?>">Hapus</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Edit progress modal (status, notes, date fields, doc fields) -->
<?php foreach($progress_list as $p): ?>
<div class="modal fade" id="editProgress<?= $p['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5>Edit Progres Tahapan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="progress_id" value="<?= $p['id']; ?>">
                <input type="hidden" name="document_id" value="<?= $selected_doc['id']; ?>">

                <label>Status</label>
                <select name="status" class="form-control mb-3">
                    <option value="completed" <?= $p['status']=="completed"?'selected':'' ?>>Completed</option>
                    <option value="pending"   <?= $p['status']=="pending"?'selected':'' ?>>Pending</option>
                    <option value="rejected"  <?= $p['status']=="rejected"?'selected':'' ?>>Rejected</option>
                </select>

                <label>Catatan</label>
                <textarea name="notes" class="form-control mb-3" rows="3"><?= e($p['notes']); ?></textarea>

                <?php if (!empty($p['doc_fields'])): ?>
                    <h6>Nomor Berkas</h6>
                    <?php foreach($p['doc_fields'] as $df): ?>
                        <div class="mb-2">
                            <label><?= e($df['label'] ?: 'Nomor Berkas'); ?></label>
                            <input type="text" name="doc_field_<?= $df['field_id'] ?>" class="form-control" value="<?= e($df['value']); ?>">
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($p['date_fields'])): ?>
                    <h6>Field Tanggal</h6>
                    <?php foreach($p['date_fields'] as $df): ?>
                        <div class="mb-2">
                              <label>
                                <?= e($df['label']); ?> 
                                <?= (!empty($df['is_required']) ? '(wajib)' : '') ?>
                            </label>

                            <input type="date" name="date_field_<?= $df['field_id'] ?>" class="form-control" value="<?= $df['date_value'] ? date('Y-m-d', strtotime($df['date_value'])) : '' ?>">
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

            <div class="modal-footer">
                <button name="update_progress" class="btn btn-success">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Delete Progress -->
<div class="modal fade" id="deleteProgress<?= $p['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="GET" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="delete_progress" value="<?= e($p['id']); ?>">
                <input type="hidden" name="doc" value="<?= e($selected_doc['id']); ?>">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <p>Yakin ingin menghapus progres <b><?= e($p['stage_name']); ?></b>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<?php endforeach; ?>

<!-- Edit realisasi modal -->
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
                <input type="date" name="realisasi_date" value="<?= $doc_inst['realisasi_date'] ? date('Y-m-d', strtotime($doc_inst['realisasi_date'])) : '' ?>" class="form-control mb-3">
            </div>

            <div class="modal-footer">
                <button class="btn btn-success">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AJAX to load dynamic fields when stage is selected -->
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

            // doc fields (nomor berkas)
            if (data.require_docnum == 1) {
                if (data.doc_fields && data.doc_fields.length > 0) {
                    html += '<h6>Nomor Berkas</h6>';
                    data.doc_fields.forEach(df => {
                        html += `
                            <div class="mb-2">
                                <label>${df.label}</label>
                                <input type="text" name="doc_field_${df.id}" class="form-control mb-3" required>
                            </div>
                        `;
                    });
                } else {
                    // default single
                    html += `
                        <label>Nomor Berkas</label>
                        <input type="text" name="doc_field_default" class="form-control mb-3" required>
                    `;
                }
            }

            // date fields
            if (data.date_fields && data.date_fields.length > 0) {
                html += '<h6>Input Tanggal Tahapan</h6>';
                data.date_fields.forEach(f => {
                    html += `
                        <div class="mb-2">
                            <label>${f.label} ${(f.is_required && f.is_required == 1) ? '(wajib)' : ''}</label>
                            <input type="date" name="date_field_${f.id}" class="form-control" 
                                ${(f.is_required && f.is_required == 1) ? 'required' : ''}>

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
