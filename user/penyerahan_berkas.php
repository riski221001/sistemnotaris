<?php
// user/penyerahan_berkas.php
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
   HANDLERS
   - update_dp_cost : update dp_amount & cost_amount
   - add_payment     : tambahkan pembayaran, update status jika lunas
   ============================================================ */

// Update dp_amount & cost_amount
if (isset($_POST['update_dp_cost'])) {
    csrf_check();

    $doc_id = intval($_POST['document_id']);
    // allow null / empty => set to NULL
    $dp = trim($_POST['dp_amount']) === "" ? null : (float)str_replace(',', '', $_POST['dp_amount']);
    $cost = trim($_POST['cost_amount']) === "" ? null : (float)str_replace(',', '', $_POST['cost_amount']);

    $upd = $pdo->prepare("UPDATE documents SET dp_amount = ?, cost_amount = ?, updated_at = NOW() WHERE id = ? AND created_by = ?");
    $upd->execute([$dp, $cost, $doc_id, $user_id]);

    header("Location: penyerahan_berkas.php?page=".$page."&doc=".$doc_id);
    exit;
}

// Add payment (DP / PELUNASAN / LUNAS)
if (isset($_POST['add_payment'])) {
    csrf_check();

    $doc_id = intval($_POST['document_id']);
    $amount = (float)str_replace(',', '', $_POST['amount']);
    $type   = in_array($_POST['payment_type'], ['DP','PELUNASAN','LUNAS']) ? $_POST['payment_type'] : 'PELUNASAN';
    $pdate  = $_POST['payment_date'] ?: date('Y-m-d');

    if ($amount > 0) {
        // Insert payment
        $ins = $pdo->prepare("INSERT INTO payments (document_id, amount, payment_type, payment_date, created_by) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$doc_id, $amount, $type, $pdate, $user_id]);
        $payment_id = $pdo->lastInsertId();

        // Optionally create a receipt (simple auto number)
        // generate receipt no: R-{YYYYMMDD}-{id}
        $receipt_no = 'R-' . date('Ymd') . '-' . str_pad($payment_id, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO receipts (payment_id, receipt_no) VALUES (?, ?)")->execute([$payment_id, $receipt_no]);

        // If payment is full settlement or type LUNAS -> set document status to LUNAS
        if ($type === 'LUNAS' || $type === 'PELUNASAN') {
            // calculate remaining after this payment
            // fetch dp_amount & cost_amount and total payments
            $doc = $pdo->prepare("SELECT dp_amount, cost_amount FROM documents WHERE id=? LIMIT 1");
            $doc->execute([$doc_id]);
            $doc_row = $doc->fetch();

            // total paid (sum of payments for this document)
            $sum = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE document_id=?");
            $sum->execute([$doc_id]);
            $paid_row = $sum->fetch();
            $total_paid = (float)$paid_row['total_paid'];

            // determine expected cost (prefer cost_amount if present, otherwise use total_paid as heuristic)
            $expected = $doc_row['cost_amount'] !== null ? (float)$doc_row['cost_amount'] : $total_paid;

            // if total_paid >= expected -> mark LUNAS
            if ($doc_row['cost_amount'] !== null && $total_paid >= (float)$doc_row['cost_amount']) {
                $pdo->prepare("UPDATE documents SET status_bayar='LUNAS' WHERE id=?")->execute([$doc_id]);
            } else {
                // if user explicitly chose LUNAS type, set LUNAS anyway
                if ($type === 'LUNAS') {
                    $pdo->prepare("UPDATE documents SET status_bayar='LUNAS', cost_amount = COALESCE(cost_amount, ?) WHERE id=?")->execute([$total_paid, $doc_id]);
                }
            }
        }

        header("Location: penyerahan_berkas.php?doc=".$doc_id."&page=".$page);
        exit;
    } else {
        $error = "Jumlah pembayaran harus lebih besar dari 0.";
    }
}

// Edit payment
if (isset($_POST['edit_payment'])) {
    csrf_check();
    
    $payment_id = intval($_POST['payment_id']);
    $doc_id     = intval($_POST['document_id']);
    $amount     = (float)str_replace(',', '', $_POST['amount']);
    $type       = in_array($_POST['payment_type'], ['DP','PELUNASAN','LUNAS']) ? $_POST['payment_type'] : 'PELUNASAN';
    $pdate      = $_POST['payment_date'] ?: date('Y-m-d');

    if ($amount > 0) {
        $upd = $pdo->prepare("UPDATE payments SET amount = ?, payment_type = ?, payment_date = ? WHERE id = ? AND created_by = ?");
        $upd->execute([$amount, $type, $pdate, $payment_id, $user_id]);

        // Recalculate LUNAS status
        $doc = $pdo->prepare("SELECT cost_amount FROM documents WHERE id=?");
        $doc->execute([$doc_id]);
        $doc_row = $doc->fetch();

        $sum = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE document_id=?");
        $sum->execute([$doc_id]);
        $paid_row = $sum->fetch();
        $total_paid = (float)$paid_row['total_paid'];

        if ($doc_row['cost_amount'] !== null && $total_paid >= (float)$doc_row['cost_amount']) {
            $pdo->prepare("UPDATE documents SET status_bayar='LUNAS' WHERE id=?")->execute([$doc_id]);
        } else {
            // Revert status to DP based on type
            $pdo->prepare("UPDATE documents SET status_bayar='DP' WHERE id=?")->execute([$doc_id]);
        }

        header("Location: penyerahan_berkas.php?doc=".$doc_id."&page=".$page);
        exit;
    } else {
        $error = "Jumlah pembayaran harus lebih besar dari 0.";
    }
}

// Delete payment
if (isset($_POST['delete_payment'])) {
    csrf_check();

    $payment_id = intval($_POST['payment_id']);
    $doc_id     = intval($_POST['document_id']);

    // verify ownership
    $check = $pdo->prepare("SELECT id FROM payments WHERE id=? AND created_by=?");
    $check->execute([$payment_id, $user_id]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM receipts WHERE payment_id=?")->execute([$payment_id]);
        $pdo->prepare("DELETE FROM payments WHERE id=?")->execute([$payment_id]);

        // Recalculate LUNAS status
        $doc = $pdo->prepare("SELECT cost_amount FROM documents WHERE id=?");
        $doc->execute([$doc_id]);
        $doc_row = $doc->fetch();

        $sum = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE document_id=?");
        $sum->execute([$doc_id]);
        $total_paid = (float)$sum->fetchColumn();

        if ($doc_row['cost_amount'] !== null && $total_paid >= (float)$doc_row['cost_amount']) {
            $pdo->prepare("UPDATE documents SET status_bayar='LUNAS' WHERE id=?")->execute([$doc_id]);
        } else {
            $pdo->prepare("UPDATE documents SET status_bayar='DP' WHERE id=?")->execute([$doc_id]);
        }
    }

    header("Location: penyerahan_berkas.php?doc=".$doc_id."&page=".$page);
    exit;
}

/* ============================================================
   READ: fetch documents for this user (pagination)
   ============================================================ */
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by = ?");
$count_stmt->execute([$user_id]);
$total_data = $count_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

$docs_stmt = $pdo->prepare("
    SELECT d.*, s.name AS source_name
    FROM documents d
    LEFT JOIN source_types s ON s.id = d.source_type_id
    WHERE d.created_by = ?
    ORDER BY d.id DESC
    LIMIT ? OFFSET ?
");
$docs_stmt->execute([$user_id, $limit, $offset]);
$documents = $docs_stmt->fetchAll();

/* ============================================================
   Helpers
   ============================================================ */
function format_idr($v) {
    if ($v === null) return '-';
    return number_format((float)$v, 0, ',', '.');
}

/* ============================================================
   Get payments for a document (used in modal)
   ============================================================ */
function get_payments($pdo, $doc_id) {
    $q = $pdo->prepare("SELECT p.*, u.username FROM payments p LEFT JOIN users u ON u.id = p.created_by WHERE p.document_id = ? ORDER BY p.payment_date DESC, p.id DESC");
    $q->execute([$doc_id]);
    return $q->fetchAll();
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Penyerahan Berkas - User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .small-muted { font-size: .9rem; color: #6c757d; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); transition: .15s; }
    </style>
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center">
        <div>
            <h3 class="page-title">Penyerahan Berkas</h3>
            <small class="text-muted">Kelola data penyerahan dan pembayaran berkas</small>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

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
                        <th>Nama Objek</th>
                        <th>Tanggal</th>
                        <th>Asal</th>
                        <th>DP</th>
                        <th>Biaya Seharusnya</th>
                        <th>Sisa</th>
                        <th>Status</th>
                        <th width="220">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = $offset + 1; ?>
                    <?php foreach ($documents as $d): 
                        // compute totals
                        $dp = $d['dp_amount'] !== null ? (float)$d['dp_amount'] : 0;
                        $cost = $d['cost_amount'] !== null ? (float)$d['cost_amount'] : null;

                        // sum payments
                        $sum_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE document_id = ?");
                        $sum_stmt->execute([$d['id']]);
                        $paid_row = $sum_stmt->fetch();
                        $total_paid = (float)$paid_row['total_paid'];

                        // remaining: if cost known -> cost - total_paid, else unknown '-'
                        $remaining = $cost !== null ? max(0, $cost - $total_paid) : null;
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= e($d['no_berkas']); ?></td>
                            <td><?= e($d['nama_objek']); ?></td>
                            <td><?= ($d['tanggal_masuk'] && $d['tanggal_masuk'] !== '0000-00-00') ? date("d/m/Y", strtotime($d['tanggal_masuk'])) : '-' ?></td>
                            <td><?= e($d['source_name']); ?></td>
                            <td class="text-end"><?= $d['dp_amount'] !== null ? format_idr($d['dp_amount']) : '-' ?></td>
                            <td class="text-end"><?= $d['cost_amount'] !== null ? format_idr($d['cost_amount']) : '-' ?></td>
                            <td class="text-end"><?= $remaining !== null ? format_idr($remaining) : '-' ?></td>
                            <td>
                                <?php if ($d['status_bayar'] == 'LUNAS'): ?>
                                    <span class="badge bg-success">LUNAS</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">BELUM LUNAS</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <!-- Edit DP/Cost -->
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editDP<?= $d['id']; ?>">Edit DP/Cost</button>

                                    <!-- Add Payment -->
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#pay<?= $d['id']; ?>">Bayar</button>

                                    <!-- View Payments -->
                                    <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#history<?= $d['id']; ?>">Riwayat</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- pagination -->
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i=1;$i<=$total_pages;$i++): ?>
                        <li class="page-item <?= $i==$page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

</div>

<!-- MODALS: Edit DP/Cost, Add Payment, Payment History -->
<?php foreach ($documents as $d): 
    // compute total paid for display in modal
    $sum_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE document_id = ?");
    $sum_stmt->execute([$d['id']]);
    $paid_row = $sum_stmt->fetch();
    $total_paid = (float)$paid_row['total_paid'];

    $dp = $d['dp_amount'] !== null ? (float)$d['dp_amount'] : 0;
    $cost = $d['cost_amount'] !== null ? (float)$d['cost_amount'] : null;
    $remaining = $cost !== null ? max(0, $cost - $total_paid) : null;

    $payments = get_payments($pdo, $d['id']);
?>
<!-- Edit DP/Cost Modal -->
<div class="modal fade" id="editDP<?= $d['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5>Edit DP & Biaya — <?= e($d['no_berkas']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="document_id" value="<?= e($d['id']); ?>">

                <div class="mb-3">
                    <label>DP (opsional)</label>
                    <input type="text" name="dp_amount" class="form-control" value="<?= $d['dp_amount'] !== null ? number_format($d['dp_amount'],0,',','.') : '' ?>" placeholder="Masukkan jumlah DP (angka)">
                    <div class="small-muted mt-1">Biarkan kosong untuk tidak mengubah / unset.</div>
                </div>

                <div class="mb-3">
                    <label>Biaya Seharusnya (opsional)</label>
                    <input type="text" name="cost_amount" class="form-control" value="<?= $d['cost_amount'] !== null ? number_format($d['cost_amount'],0,',','.') : '' ?>" placeholder="Masukkan biaya seharusnya (angka)">
                    <div class="small-muted mt-1">Jika diisi, sistem akan menghitung sisa berdasarkan total pembayaran.</div>
                </div>

            </div>
            <div class="modal-footer">
                <button name="update_dp_cost" class="btn btn-success">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Payment Modal -->
<div class="modal fade" id="pay<?= $d['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5>Tambah Pembayaran — <?= e($d['no_berkas']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="document_id" value="<?= e($d['id']); ?>">

                <div class="mb-3">
                    <label>Tanggal Pembayaran</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d'); ?>">
                </div>

                <div class="mb-3">
                    <label>Tipe Pembayaran</label>
                    <select name="payment_type" class="form-control">
                        <option value="DP" <?= $d['status_bayar']=='DP' ? 'selected' : '' ?>>DP</option>
                        <option value="PELUNASAN">PELUNASAN</option>
                        <option value="LUNAS">LUNAS (tandai lunas)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Jumlah (IDR)</label>
                    <input type="text" name="amount" class="form-control" required placeholder="contoh: 500000">
                    <div class="small-muted mt-1">Masukkan angka tanpa simbol. Jika ingin langsung melunasi sisa, isi jumlah sesuai sisa.</div>
                </div>

                <?php if ($cost !== null): ?>
                    <div class="alert alert-info small-muted">
                        Total dibayarkan saat ini: <b><?= format_idr($total_paid) ?></b><br>
                        Biaya seharusnya: <b><?= format_idr($cost) ?></b><br>
                        <b>Sisa saat ini: <?= format_idr($remaining) ?></b>
                    </div>
                <?php endif; ?>

            </div>
            <div class="modal-footer">
                <button name="add_payment" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment History Modal -->
<div class="modal fade" id="history<?= $d['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Riwayat Pembayaran — <?= e($d['no_berkas']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($payments)): ?>
                    <div class="alert alert-warning">Belum ada pembayaran tercatat.</div>
                <?php else: ?>
                    <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Tgl</th>
                                <th>Tipe</th>
                                <th>Jumlah</th>
                                <th>User</th>
                                <th>Receipt</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): 
                                // try find receipt
                                $r = $pdo->prepare("SELECT receipt_no FROM receipts WHERE payment_id = ? LIMIT 1");
                                $r->execute([$p['id']]);
                                $rc = $r->fetchColumn();
                            ?>
                                <tr>
                                    <td><?= ($p['payment_date'] && $p['payment_date'] !== '0000-00-00') ? date("d/m/Y", strtotime($p['payment_date'])) : '-' ?></td>
                                    <td><?= e($p['payment_type']); ?></td>
                                    <td class="text-end"><?= format_idr($p['amount']); ?></td>
                                    <td><?= e($p['username'] ?? ''); ?></td>
                                    <td><?= $rc ? e($rc) : '-'; ?></td>
                                    <td>
                                        <div class="d-flex gap-1 justify-content-end">
                                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPay<?= $p['id']; ?>">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus riwayat pembayaran ini?');">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="delete_payment" value="1">
                                                <input type="hidden" name="payment_id" value="<?= $p['id']; ?>">
                                                <input type="hidden" name="document_id" value="<?= $d['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Payment Modals -->
<?php foreach ($payments as $p): ?>
<div class="modal fade" id="editPay<?= $p['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5>Edit Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="document_id" value="<?= e($d['id']); ?>">
                <input type="hidden" name="payment_id" value="<?= e($p['id']); ?>">

                <div class="mb-3">
                    <label>Tanggal Pembayaran</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= e($p['payment_date']); ?>">
                </div>

                <div class="mb-3">
                    <label>Tipe Pembayaran</label>
                    <select name="payment_type" class="form-control">
                        <option value="DP" <?= $p['payment_type']=='DP' ? 'selected' : '' ?>>DP</option>
                        <option value="PELUNASAN" <?= $p['payment_type']=='PELUNASAN' ? 'selected' : '' ?>>PELUNASAN</option>
                        <option value="LUNAS" <?= $p['payment_type']=='LUNAS' ? 'selected' : '' ?>>LUNAS</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Jumlah (IDR)</label>
                    <input type="text" name="amount" class="form-control" required value="<?= (int)$p['amount'] ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button name="edit_payment" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
