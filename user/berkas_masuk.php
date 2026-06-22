<?php
    
error_reporting(E_ALL);
ini_set('display_errors', 1);

    
require_once "../config.php";
require_login();
require_user();

csrf_token();

/* ============================================================
   SETTING NOMOR BERKAS
============================================================ */
$settingNomor = $pdo->query("
    SELECT * FROM setting_nomor_berkas
    ORDER BY id DESC
    LIMIT 1
")->fetch();

$isAutoNumber = $settingNomor && $settingNomor['is_auto'] == 1;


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

if ($isAutoNumber) {
    $lockStmt = $pdo->prepare("
        SELECT * FROM setting_nomor_berkas
        WHERE id = ?
        FOR UPDATE
    ");
    $lockStmt->execute([$settingNomor['id']]);
    $settingNomor = $lockStmt->fetch();
}


function generateNomorBerkas(PDO $pdo, array $setting): array
{
    $start = (int)$setting['start_number'];

    // Ambil semua nomor yang sudah dipakai (hanya angka depan)
    $stmt = $pdo->query("
        SELECT CAST(SUBSTRING_INDEX(no_berkas, '{$setting['separator_char']}', 1) AS UNSIGNED) AS num
        FROM documents
        WHERE no_berkas IS NOT NULL
        ORDER BY num ASC
    ");

    $usedNumbers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $next = $start;

    foreach ($usedNumbers as $num) {
        if ((int)$num === $next) {
            $next++;
        } elseif ((int)$num > $next) {
            break; // ketemu bolongan
        }
    }

    return [
        'nomor' => $next . $setting['separator_char'] . $setting['suffix_year'],
        'next'  => $next
    ];
}



/* ============================================================
   CREATE
============================================================ */
if (isset($_POST['add'])) {
    csrf_check();

    try {
        $pdo->beginTransaction();
        
        // ============================
        // GENERATE NOMOR BERKAS
        // ============================
        $autoNumberData = null;
        
        if ($isAutoNumber) {
            $autoNumberData = generateNomorBerkas($pdo, $settingNomor);

        }


        // 1. Insert documents (tanpa kolom proses)
        $stmt = $pdo->prepare("
            INSERT INTO documents 
            (no_berkas, source_type_id, nama_objek, nama_pemohon, lokasi, tanggal_masuk,
             status_bayar, dp_amount, cost_amount, tujuan_proses, keterangan, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $noBerkasFinal = $isAutoNumber
            ? $autoNumberData['nomor']
            : trim($_POST['no_berkas']);
        
        $stmt->execute([
            $noBerkasFinal,
            $_POST['source_type_id'],
            trim($_POST['nama_objek']),
            trim($_POST['nama_pemohon']),
            trim($_POST['lokasi']),
            $_POST['tanggal_masuk'],
            $_POST['status_bayar'],
            $_POST['dp_amount'] ?: null,
            $_POST['cost_amount'] ?: null,
            trim($_POST['tujuan_proses']),
            trim($_POST['keterangan']),
            $_SESSION['user_id']
        ]);
        
                $document_id = $pdo->lastInsertId();

        // 2. Insert multi lembaga ke document_institutions
        $stmtInst = $pdo->prepare("
            INSERT INTO document_institutions
            (document_id, institution_id, assigned_by)
            VALUES (?, ?, ?)
        ");

        foreach ($_POST['institutions'] as $institution_id) {
            $stmtInst->execute([
                $document_id,
                $institution_id,
                $_SESSION['user_id']
            ]);
        }
        // ============================
        // UPDATE LAST NUMBER
        // ============================
        if ($isAutoNumber && $autoNumberData) {
            $pdo->prepare("
                UPDATE setting_nomor_berkas
                SET last_number = ?
                WHERE id = ?
            ")->execute([
                $autoNumberData['next'],
                $settingNomor['id']
            ]);
        }


        $pdo->commit();
        header("Location: berkas_masuk.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Gagal menyimpan data: " . $e->getMessage());
    }
}


/* ============================================================
   UPDATE
============================================================ */
if (isset($_POST['update'])) {
    csrf_check();

    try {
        $pdo->beginTransaction();

        // 1. Update documents (tanpa proses)
          $stmt = $pdo->prepare("
            UPDATE documents
            SET no_berkas=?, source_type_id=?, nama_objek=?, nama_pemohon=?, lokasi=?,
                tanggal_masuk=?, status_bayar=?, dp_amount=?, cost_amount=?,
                tujuan_proses=?, keterangan=?
            WHERE id=? AND created_by=?
        ");
        
        $stmt->execute([
            trim($_POST['no_berkas']),
            $_POST['source_type_id'],
            trim($_POST['nama_objek']),
            trim($_POST['nama_pemohon']),
            trim($_POST['lokasi']),
            $_POST['tanggal_masuk'],
            $_POST['status_bayar'],
            $_POST['dp_amount'] ?: null,
            $_POST['cost_amount'] ?: null,
            trim($_POST['tujuan_proses']),
            trim($_POST['keterangan']),
            $_POST['id'],
            $_SESSION['user_id']
        ]);



// =====================
// UPDATE LEMBAGA (AMAN FK)
// =====================

// Ambil lembaga lama
$old = $pdo->prepare("
    SELECT institution_id 
    FROM document_institutions 
    WHERE document_id=?
");
$old->execute([$_POST['id']]);
$oldInstitutions = $old->fetchAll(PDO::FETCH_COLUMN);

// Lembaga baru dari form
$newInstitutions = $_POST['institutions'] ?? [];

// Yang dihapus user
$toDelete = array_diff($oldInstitutions, $newInstitutions);

// Yang ditambah user
$toInsert = array_diff($newInstitutions, $oldInstitutions);

// DELETE hanya yang tidak dipakai lagi
if (!empty($toDelete)) {
    $in = implode(',', array_fill(0, count($toDelete), '?'));
    $del = $pdo->prepare("
        DELETE FROM document_institutions
        WHERE document_id=? AND institution_id IN ($in)
    ");
    $del->execute(array_merge([$_POST['id']], $toDelete));
}

// INSERT yang baru
$ins = $pdo->prepare("
    INSERT INTO document_institutions
    (document_id, institution_id, assigned_by)
    VALUES (?, ?, ?)
");

foreach ($toInsert as $institution_id) {
    $ins->execute([
        $_POST['id'],
        $institution_id,
        $_SESSION['user_id']
    ]);
}


        $pdo->commit();
        header("Location: berkas_masuk.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Gagal update data: " . $e->getMessage());
    }
}


/* ============================================================
   DELETE
============================================================ */
if (isset($_POST['delete'])) {
    csrf_check();

    try {
        $pdo->beginTransaction();

        $docId = intval($_POST['delete']);

        // 1. Hapus relasi dulu (anak)
        $stmt = $pdo->prepare("
            DELETE FROM document_institutions
            WHERE document_id = ?
        ");
        $stmt->execute([$docId]);

        // 2. Baru hapus document (parent)
        $stmt = $pdo->prepare("
            DELETE FROM documents
            WHERE id = ? AND created_by = ?
        ");
        $stmt->execute([
            $docId,
            $_SESSION['user_id']
        ]);

        $pdo->commit();

        header("Location: berkas_masuk.php");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Gagal menghapus data: " . $e->getMessage());
    }
}

/* ============================================================
   READ + PAGINATION
============================================================ */
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by=?");
$count_stmt->execute([$_SESSION['user_id']]);
$total_data = $count_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

$docs = $pdo->prepare("
    SELECT 
        d.*,
        s.name AS source_name,
        GROUP_CONCAT(i.name SEPARATOR ', ') AS institutions
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    LEFT JOIN document_institutions di ON di.document_id = d.id
    LEFT JOIN institutions i ON i.id = di.institution_id
    WHERE d.created_by = ?
    GROUP BY d.id
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");

$docs->execute([$_SESSION['user_id']]);
$documents = $docs->fetchAll();
$docInstitutions = [];

$stmt = $pdo->prepare("
    SELECT document_id, institution_id
    FROM document_institutions
    WHERE document_id IN (
        SELECT id FROM documents WHERE created_by=?
    )
");
$stmt->execute([$_SESSION['user_id']]);

foreach ($stmt->fetchAll() as $row) {
    $docInstitutions[$row['document_id']][] = $row['institution_id'];
}

/* ============================================================
   MAP STATUS VERIFIKASI PER DOKUMEN
============================================================ */
$verificationMap = [];

$verStmt = $pdo->query("
    SELECT 
        d.id AS document_id,
        COUNT(fv.id) AS total_rule,
        SUM(CASE WHEN dv.status = 'ACCEPT' THEN 1 ELSE 0 END) AS accepted
    FROM documents d
    LEFT JOIN file_verifications fv
        ON fv.source_type_id = d.source_type_id
    LEFT JOIN document_verifications dv
        ON dv.document_id = d.id
       AND dv.file_verification_id = fv.id
    GROUP BY d.id
");

foreach ($verStmt->fetchAll() as $row) {
    if ($row['total_rule'] == 0) {
        $verificationMap[$row['document_id']] = '-';
    } elseif ($row['accepted'] == 0) {
        $verificationMap[$row['document_id']] =
            "<span class='badge bg-secondary'>BELUM</span>";
    } elseif ($row['accepted'] < $row['total_rule']) {
        $verificationMap[$row['document_id']] =
            "<span class='badge bg-warning text-dark'>SEBAGIAN</span>";
    } else {
        $verificationMap[$row['document_id']] =
            "<span class='badge bg-success'>SELESAI</span>";
    }
}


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
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Berkas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal_masuk" class="form-control" required>
                    </div>

<?php
$previewNomor = '';
if ($isAutoNumber) {
    $preview = generateNomorBerkas($pdo, $settingNomor);
    $previewNomor = $preview['nomor'];
}
?>

<div class="mb-3">
    <label>No Berkas</label>
    <input type="text"
        name="no_berkas"
        class="form-control"
        <?= $isAutoNumber ? 'readonly' : 'required'; ?>
        value="<?= e($previewNomor); ?>">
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
                        <label class="fw-bold">Proses (Lembaga)</label>
                        <div class="row">
                            <?php foreach ($institutions as $i): ?>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="institutions[]"
                                               value="<?= $i['id']; ?>"
                                               id="inst_add_<?= $i['id']; ?>">
                                        <label class="form-check-label" for="inst_add_<?= $i['id']; ?>">
                                            <?= e($i['name']); ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>Tujuan Proses</label>
                        <input type="text" name="tujuan_proses" class="form-control"
                               placeholder="Contoh: Balik Nama / AJB / Hibah" required>
                    </div>

                    <div class="mb-3">
                        <label>Keterangan</label>
                        <textarea name="keterangan" class="form-control"
                                  placeholder="Catatan tambahan (opsional)"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button name="add" class="btn btn-primary">Simpan</button>
                </div>
            </form>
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
                <th>Asal</th>
                <th>Nama Pemohon</th>
                <th>Nama Objek</th>
                <th>Lokasi</th>
                <th>Tujuan Proses</th>
                <th>Status Bayar</th>
                <th>DP</th>
                <th>Biaya</th>
                <th>Selisih</th>
                <th>Proses</th>
                <th>Status Verifikasi</th>
                <th>Keterangan</th>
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
                    <td><?= e($d['source_name']); ?></td>
                    <td><?= e($d['nama_pemohon']); ?></td>
                    <td><?= e($d['nama_objek']); ?></td>
					<td><?= e($d['lokasi']); ?></td>
					<td><?= e($d['tujuan_proses']); ?></td>
                    <td><?= e($d['status_bayar']); ?></td>
                    <td>Rp <?= number_format($dp); ?></td>
                    <td>Rp <?= number_format($biaya); ?></td>
                    <td><b>Rp <?= number_format($selisih); ?></b></td>
					<td><?= e($d['institutions'] ?: '-'); ?></td>
				    <td>
                        <a href="verifikasi_detail.php?document_id=<?= $d['id']; ?>"
                           class="text-decoration-none">
                            <?= $verificationMap[$d['id']] ?? '-' ?>
                        </a>
                    </td>

                    <td><?= e($d['keterangan'] ?: '-'); ?></td>



                          <td>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                data-bs-target="#edit<?= $d['id']; ?>">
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
    <label class="fw-bold">Proses (Lembaga)</label>
    <div class="row">
        <?php
            $selected = $docInstitutions[$d['id']] ?? [];
        ?>
        <?php foreach ($institutions as $i): ?>
            <div class="col-md-4">
                <div class="form-check">
                    <input class="form-check-input"
                           type="checkbox"
                           name="institutions[]"
                           value="<?= $i['id']; ?>"
                           id="inst_edit_<?= $d['id']; ?>_<?= $i['id']; ?>"
                           <?= in_array($i['id'], $selected) ? 'checked' : ''; ?>>
                    <label class="form-check-label"
                           for="inst_edit_<?= $d['id']; ?>_<?= $i['id']; ?>">
                        <?= e($i['name']); ?>
                    </label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>


<div class="mb-3">
    <label>Tujuan Proses</label>
    <input type="text" name="tujuan_proses" class="form-control"
           value="<?= e($d['tujuan_proses']); ?>" required>
</div>

<div class="mb-3">
    <label>Keterangan</label>
    <textarea name="keterangan" class="form-control"><?= e($d['keterangan']); ?></textarea>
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
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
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
