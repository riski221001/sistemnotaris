<?php
require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ============================
   CREATE
============================ */
if (isset($_POST['add'])) {
    csrf_check();
    $name = trim($_POST['name']);

    if ($name !== "") {
        $stmt = $pdo->prepare("INSERT INTO institutions (name) VALUES (?)");
        $stmt->execute([$name]);
    }

    header("Location: lembaga.php");
    exit;
}

/* ============================
   UPDATE
============================ */
if (isset($_POST['update'])) {
    csrf_check();

    $id   = intval($_POST['id']);
    $name = trim($_POST['name']);

    if ($name !== "") {
        $stmt = $pdo->prepare("UPDATE institutions SET name=? WHERE id=?");
        $stmt->execute([$name, $id]);
    }

    header("Location: lembaga.php");
    exit;
}

/* ============================
   DELETE
============================ */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $stmt = $pdo->prepare("DELETE FROM institutions WHERE id=?");
    $stmt->execute([$id]);

    header("Location: lembaga.php");
    exit;
}

/* ============================
   READ & PAGINATION
============================ */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$total_data  = $pdo->query("SELECT COUNT(*) FROM institutions")->fetchColumn();
$total_pages = ceil($total_data / $limit);

$rows = $pdo->query("SELECT * FROM institutions ORDER BY id DESC LIMIT $limit OFFSET $offset")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Kelola Lembaga</title>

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
                Kelola Lembaga
            </h3>

            <small class="text-muted">
                Kelola data lembaga
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- BUTTON TAMBAH -->
    <div class="mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Kelola Lembaga
        </button>
    </div>

    <!-- MODAL TAMBAH -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Lembaga</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                    <div class="mb-3">
                        <label class="mb-2">Nama Lembaga</label>
                        <input type="text" name="name" class="form-control" placeholder="Masukkan nama lembaga" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button name="add" class="btn btn-primary"><i class="bi bi-save"></i> Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Data Lembaga
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="80">No</th>
                            <th>Lembaga</th>
                            <th width="180">Aksi</th>
                        </tr>
                    </thead>

        <tbody>
            <?php $no = $offset + 1; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= e($r['name']); ?></td>
                    <td>
                        <button class="btn btn-warning btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $r['id']; ?>">
                            <i class="bi bi-pencil-square"></i> Edit
                        </button>

                        <button class="btn btn-danger btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteModal<?= $r['id']; ?>">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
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

<!-- ===============================
     MODAL EDIT DI LUAR TABEL
=============================== -->
<?php foreach ($rows as $r): ?>
<div class="modal fade" id="editModal<?= $r['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Edit Lembaga</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="id" value="<?= e($r['id']); ?>">

                <div class="mb-3">
                    <label>Nama Lembaga</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= e($r['name']); ?>" required>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button name="update" class="btn btn-success">
                    <i class="bi bi-check-circle"></i> Update
                </button>
            </div>

        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- MODAL DELETE -->
<?php foreach ($rows as $r): ?>
<div class="modal fade" id="deleteModal<?= $r['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="GET" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hapus Lembaga</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Yakin ingin menghapus lembaga <b><?= e($r['name']); ?></b>?</p>
                <input type="hidden" name="delete" value="<?= $r['id']; ?>">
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
