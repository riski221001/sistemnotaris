<?php
require_once "../config.php";
require_login();

csrf_token();

// ============================
// DATA MASTER
// ============================

// Asal Berkas
$sourceTypes = $pdo->query("
    SELECT * FROM source_types ORDER BY name
")->fetchAll();

// User (Verifier)
$users = $pdo->query("
    SELECT id, name, username FROM users ORDER BY name
")->fetchAll();

// ============================
// INSERT
// ============================
$message = "";

if (isset($_POST['add'])) {
    csrf_check();

    $source_type_id = intval($_POST['source_type_id']);
    $document_name  = trim($_POST['document_name']);
    $verified_by    = intval($_POST['verified_by']);

    if ($source_type_id && $document_name !== "" && $verified_by) {
        $stmt = $pdo->prepare("
            INSERT INTO file_verifications
            (source_type_id, document_name, verified_by)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$source_type_id, $document_name, $verified_by]);

        $message = "<div class='alert alert-success'>Data berhasil ditambahkan.</div>";
    }
}

// ============================
// UPDATE
// ============================
if (isset($_POST['update'])) {
    csrf_check();

    $id             = intval($_POST['id']);
    $source_type_id = intval($_POST['source_type_id']);
    $document_name  = trim($_POST['document_name']);
    $verified_by    = intval($_POST['verified_by']);

    $stmt = $pdo->prepare("
        UPDATE file_verifications
        SET source_type_id=?, document_name=?, verified_by=?
        WHERE id=?
    ");
    $stmt->execute([$source_type_id, $document_name, $verified_by, $id]);

    $message = "<div class='alert alert-success'>Data berhasil diperbarui.</div>";
}

// ============================
// DELETE (AMAN - POST + CSRF)
// ============================
if (isset($_POST['delete'])) {
    csrf_check();

    $id = intval($_POST['id']);

    $stmt = $pdo->prepare("DELETE FROM file_verifications WHERE id=?");
    $stmt->execute([$id]);

    $message = "<div class='alert alert-success'>Data berhasil dihapus.</div>";
}

// ============================
// GET DATA & PAGINATION
// ============================
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$total_data  = $pdo->query("SELECT COUNT(*) FROM file_verifications")->fetchColumn();
$total_pages = ceil($total_data / $limit);

$rows = $pdo->query("
    SELECT fv.*, 
           st.name AS source_name,
           u.name AS verifier_name,
           u.username
    FROM file_verifications fv
    JOIN source_types st ON st.id = fv.source_type_id
    JOIN users u ON u.id = fv.verified_by
    ORDER BY fv.id DESC
    LIMIT $limit OFFSET $offset
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola Verifikasi Berkas</title>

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
                Kelola Verifikasi Berkas
            </h3>

            <small class="text-muted">
                Pengaturan verifikasi per dokumen
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <?= $message ?>

    <!-- ADD BUTTON -->
    <div class="mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Verifikasi
        </button>
    </div>

    <!-- MODAL TAMBAH -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Verifikasi Berkas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">
                        <label>Asal Berkas</label>
                        <select name="source_type_id" class="form-control" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($sourceTypes as $st): ?>
                                <option value="<?= $st['id']; ?>"><?= e($st['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Nama Dokumen</label>
                        <input name="document_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Diverifikasi Oleh</label>
                        <select name="verified_by" class="form-control" required>
                            <option value="">-- Pilih User --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id']; ?>">
                                    <?= e($u['name']); ?> (<?= e($u['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button name="add" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================
         TABEL DATA
    ============================= -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Data Verifikasi Berkas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>Asal Berkas</th>
                            <th>Dokumen</th>
                            <th>Verifier</th>
                            <th>Tanggal</th>
                            <th width="180">Aksi</th>
                        </tr>
                    </thead>

        <tbody>
        <?php $no = $offset + 1; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= e($r['source_name']); ?></td>
                <td><?= e($r['document_name']); ?></td>
                <td><?= e($r['verifier_name']); ?> (<?= e($r['username']); ?>)</td>
                <td><?= e($r['created_at']); ?></td>
                <td>
                    <button class="btn btn-warning btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#edit<?= $r['id']; ?>">
                        <i class="bi bi-pencil-square"></i> Edit
                    </button>

                    <button class="btn btn-danger btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#delete<?= $r['id']; ?>">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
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

<!-- ============================
     MODAL EDIT
============================= -->
<?php foreach ($rows as $r): ?>
<div class="modal fade" id="edit<?= $r['id']; ?>">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Verifikasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="update" value="1">
                <input type="hidden" name="id" value="<?= $r['id']; ?>">

                <div class="mb-3">
                    <label>Asal Berkas</label>
                    <select name="source_type_id" class="form-control">
                        <?php foreach ($sourceTypes as $st): ?>
                            <option value="<?= $st['id']; ?>"
                                <?= ($st['id']==$r['source_type_id'])?'selected':'' ?>>
                                <?= e($st['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Nama Dokumen</label>
                    <input name="document_name"
                           class="form-control"
                           value="<?= e($r['document_name']); ?>">
                </div>

                <div class="mb-3">
                    <label>Diverifikasi Oleh</label>
                    <select name="verified_by" class="form-control">
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id']; ?>"
                                <?= ($u['id']==$r['verified_by'])?'selected':'' ?>>
                                <?= e($u['name']); ?> (<?= e($u['username']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button class="btn btn-success"><i class="bi bi-check-circle"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DELETE -->
<div class="modal fade" id="delete<?= $r['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="delete" value="1">
                <input type="hidden" name="id" value="<?= $r['id']; ?>">
                <p>Yakin ingin menghapus data verifikasi untuk dokumen <b><?= e($r['document_name']); ?></b>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
