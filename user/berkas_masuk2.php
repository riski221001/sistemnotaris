<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

// Ambil daftar asal berkas
$source_types = $pdo->query("SELECT * FROM source_types ORDER BY name")->fetchAll();

// Ambil daftar lembaga
$institutions = $pdo->query("SELECT * FROM institutions ORDER BY name")->fetchAll();

/* ============================================================
   PAGINATION
============================================================ */
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

/* ============================================================
   CREATE
============================================================ */
if (isset($_POST['add'])) {
    csrf_check();

    $stmt = $pdo->prepare("
    INSERT INTO documents 
    (no_berkas, source_type_id, nama_objek, nama_pemohon, lokasi, tanggal_masuk, status_bayar, proses, dp_amount, cost_amount, created_by)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

    $stmt->execute([
        trim($_POST['no_berkas']),
        $_POST['source_type_id'],
        trim($_POST['nama_objek']),
        trim($_POST['nama_pemohon']),
        trim($_POST['lokasi']),
        trim($_POST['tanggal_masuk']),
        trim($_POST['status_bayar']),
        trim($_POST['proses']),
        $_POST['dp_amount'] ?: null,
        $_POST['cost_amount'] ?: null,
        $_SESSION['user_id']
    ]);


    header("Location: berkas_masuk.php");
    exit;
}

/* ============================================================
   UPDATE
============================================================ */
if (isset($_POST['update'])) {
    csrf_check();

        $stmt = $pdo->prepare("
            UPDATE documents
            SET no_berkas=?, source_type_id=?, nama_objek=?, nama_pemohon=?, lokasi=?, tanggal_masuk=?, status_bayar=?, proses=?, dp_amount=?, cost_amount=?
            WHERE id=? AND created_by=?
        ");

        $stmt->execute([
            trim($_POST['no_berkas']),
            $_POST['source_type_id'],
            trim($_POST['nama_objek']),
            trim($_POST['nama_pemohon']),
            trim($_POST['lokasi']),
            trim($_POST['tanggal_masuk']),
            trim($_POST['status_bayar']),
            trim($_POST['proses']),
            $_POST['dp_amount'] ?: null,
            $_POST['cost_amount'] ?: null,
            $_POST['id'],
            $_SESSION['user_id']
        ]);


    header("Location: berkas_masuk.php");
    exit;
}

/* ============================================================
   DELETE
============================================================ */
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM documents WHERE id=? AND created_by=?");
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);

    header("Location: berkas_masuk.php");
    exit;
}

/* ============================================================
   READ + PAGINATION
============================================================ */
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by=?");
$count_stmt->execute([$_SESSION['user_id']]);
$total_data = $count_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

$docs = $pdo->prepare("
    SELECT d.*, s.name AS source_name
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    WHERE d.created_by = ?
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$docs->execute([$_SESSION['user_id']]);
$documents = $docs->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Berkas Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center">
        <div>
            <h3 class="page-title">Data Berkas Masuk</h3>
            <small class="text-muted">Kelola data berkas yang masuk</small>
        </div>
    </div>

    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-circle"></i> Tambah Berkas
    </button>

    <!-- MODAL TAMBAH -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Berkas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal_masuk" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>No Berkas</label>
                        <input type="text" name="no_berkas" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Nama Objek</label>
                        <input type="text" name="nama_objek" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label>Nama Pemohon</label>
                        <input type="text" name="nama_pemohon" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" required>
                    </div>


                    <div class="mb-3">
                        <label>Status Bayar</label>
                        <select name="status_bayar" class="form-control" required>
                            <option value="-">-</option>
                            <option value="DP">DP</option>
                            <option value="LUNAS">LUNAS</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Jumlah DP (Opsional)</label>
                        <input type="number" step="0.01" name="dp_amount" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label>Biaya Seharusnya (Opsional)</label>
                        <input type="number" step="0.01" name="cost_amount" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label>Asal Berkas</label>
                        <select name="source_type_id" class="form-control" required>
                            <?php foreach ($source_types as $st): ?>
                                <option value="<?= $st['id']; ?>"><?= e($st['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label>Proses (Lembaga)</label>
                        <select name="proses" class="form-control" required>
                            <?php foreach ($institutions as $i): ?>
                                <option value="<?= e($i['name']); ?>"><?= e($i['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button name="add" class="btn btn-primary">Simpan</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-body">
            <div class="table-responsive">
    <!-- TABLE -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th width="50">No</th>
                <th>Tanggal</th>
                <th>No Berkas</th>
                <th>Nama Objek</th>
                <th>Nama Pemohon</th>
                <th>Lokasi</th>
                <th>Status Bayar</th>
                <th>DP</th>
                <th>Biaya</th>
                <th>Selisih</th>
                <th>Asal</th>
                <th>Proses</th>
                <th>Aksi</th>
            </tr>
        </thead>


        <tbody>
            <?php $no = $offset + 1; ?>
            <?php foreach ($documents as $d): ?>
                <?php
                    $tgl = date("d/m/Y", strtotime($d['tanggal_masuk']));
                    $tgl_edit = date("Y-m-d", strtotime($d['tanggal_masuk']));
                    $dp = $d['dp_amount'] ?: 0;
                    $biaya = $d['cost_amount'] ?: 0;
                    $selisih = $biaya - $dp;
                ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= e($tgl); ?></td>
                    <td><?= e($d['no_berkas']); ?></td>
                    <td><?= e($d['nama_objek']); ?></td>
                    <td><?= e($d['nama_pemohon']); ?></td>
					<td><?= e($d['lokasi']); ?></td>
                    <td><?= e($d['status_bayar']); ?></td>
                    <td>Rp <?= number_format($dp); ?></td>
                    <td>Rp <?= number_format($biaya); ?></td>
                    <td><b>Rp <?= number_format($selisih); ?></b></td>
                    <td><?= e($d['source_name']); ?></td>
                    <td><?= e($d['proses']); ?></td>

                    <td>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $d['id']; ?>">
                            Edit
                        </button>

                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#delete<?= $d['id']; ?>">
                            Hapus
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
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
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

<!-- MODAL EDIT -->
<?php foreach ($documents as $d): ?>
<?php 
    $tgl_edit = date("Y-m-d", strtotime($d['tanggal_masuk']));
?>
<div class="modal fade" id="edit<?= $d['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">

            <div class="modal-header">
                <h5>Edit Berkas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="id" value="<?= e($d['id']); ?>">

                <div class="mb-3">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal_masuk" class="form-control"
                           value="<?= e($tgl_edit); ?>" required>
                </div>

                <div class="mb-3">
                    <label>No Berkas</label>
                    <input type="text" name="no_berkas" class="form-control"
                           value="<?= e($d['no_berkas']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Nama Objek</label>
                    <input type="text" name="nama_objek" class="form-control"
                           value="<?= e($d['nama_objek']); ?>" required>
                </div>
				<div class="mb-3">
                    <label>Nama Pemohon</label>
                    <input type="text" name="nama_pemohon" class="form-control"
                           value="<?= e($d['nama_pemohon']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Lokasi</label>
                    <input type="text" name="lokasi" class="form-control"
                           value="<?= e($d['lokasi']); ?>" required>
                </div>

                <div class="mb-3">
                    <label>Status Bayar</label>
                    <select name="status_bayar" class="form-control">
                        <option value="DP" <?= $d['status_bayar']=="DP"?"selected":"" ?>>DP</option>
                        <option value="LUNAS" <?= $d['status_bayar']=="LUNAS"?"selected":"" ?>>LUNAS</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Jumlah DP</label>
                    <input type="number" step="0.01" name="dp_amount"
                           value="<?= e($d['dp_amount']); ?>" class="form-control">
                </div>

                <div class="mb-3">
                    <label>Biaya Seharusnya</label>
                    <input type="number" step="0.01" name="cost_amount"
                           value="<?= e($d['cost_amount']); ?>" class="form-control">
                </div>

                <div class="mb-3">
                    <label>Asal Berkas</label>
                    <select name="source_type_id" class="form-control">
                        <?php foreach ($source_types as $st): ?>
                            <option value="<?= $st['id']; ?>" <?= $st['id']==$d['source_type_id']?'selected':'' ?>>
                                <?= e($st['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Proses (Lembaga)</label>
                    <select name="proses" class="form-control">
                        <?php foreach ($institutions as $i): ?>
                            <option value="<?= e($i['name']); ?>" <?= $i['name']==$d['proses']?'selected':'' ?>>
                                <?= e($i['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button name="update" class="btn btn-success">Update</button>
            </div>

        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- MODAL DELETE -->
<?php foreach ($documents as $d): ?>
<div class="modal fade" id="delete<?= $d['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="GET" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="delete" value="<?= e($d['id']); ?>">
                <p>Yakin ingin menghapus berkas <b><?= e($d['no_berkas']); ?></b>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
