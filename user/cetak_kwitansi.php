<?php
require_once "../config.php";
require_login();
require_user();

csrf_token();

$user_id = $_SESSION['user_id'];

/* ============================================================
   FILTER STATUS
============================================================ */
$status_filter = isset($_GET['status']) ? $_GET['status'] : "";

/* ============================================================
   PAGINATION
============================================================ */
$limit = 10;
$page  = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$where = "WHERE d.created_by = ?";
$params = [$user_id];

if ($status_filter == "LUNAS") {
    $where .= " AND p.payment_type = 'LUNAS'";
} elseif ($status_filter == "BELUM") {
    $where .= " AND p.payment_type != 'LUNAS'";
}

/* Total data */
$count_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM payments p
    JOIN documents d ON d.id = p.document_id
    $where
");
$count_stmt->execute($params);
$total_data = $count_stmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

/* Data tabel */
$data_stmt = $pdo->prepare("
    SELECT p.*, d.no_berkas, d.nama_objek, d.cost_amount, d.dp_amount, s.name AS source_name, r.receipt_no
    FROM payments p
    JOIN documents d ON d.id = p.document_id
    JOIN source_types s ON s.id = d.source_type_id
    LEFT JOIN receipts r ON r.payment_id = p.id
    $where
    ORDER BY p.id DESC
    LIMIT $limit OFFSET $offset
");
$data_stmt->execute($params);
$payments = $data_stmt->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Kwitansi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body>
<?php include "sidebar.php"; ?>
<div class="content">

    <div class="topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Cetak Kwitansi</h3>
            <small class="text-muted">Cetak tanda terima dan kwitansi pembayaran</small>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" class="mb-3">
        <div class="input-group" style="max-width: 400px;">
            <select name="status" class="form-control">
                <option value="">-- Semua Status --</option>
                <option value="LUNAS" <?= ($status_filter=="LUNAS"?"selected":"") ?>>LUNAS</option>
                <option value="BELUM" <?= ($status_filter=="BELUM"?"selected":"") ?>>BELUM LUNAS</option>
            </select>
            <button class="btn btn-primary">Filter</button>
        </div>
    </form>

    <!-- TABLE -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-receipt"></i> Daftar Berkas
        </div>
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="50">No</th>
                        <th>Tgl Bayar</th>
                        <th>No Receipt</th>
                        <th>No Berkas</th>
                        <th>Nama Objek</th>
                        <th>Tipe</th>
                        <th>Jumlah Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php $no = $offset + 1; ?>
                <?php foreach ($payments as $p): ?>
                    <?php
                        $tgl = $p['payment_date'] ? date("d/m/Y", strtotime($p['payment_date'])) : "-";
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= e($tgl); ?></td>
                        <td><?= e($p['receipt_no'] ?: '-'); ?></td>
                        <td><?= e($p['no_berkas']); ?></td>
                        <td><?= e($p['nama_objek']); ?></td>
                        <td>
                            <?php if ($p['payment_type'] == "LUNAS"): ?>
                                <span class="badge bg-success">LUNAS</span>
                            <?php elseif ($p['payment_type'] == "DP"): ?>
                                <span class="badge bg-primary">DP</span>
                            <?php else: ?>
                                <span class="badge bg-info text-dark">PELUNASAN</span>
                            <?php endif; ?>
                        </td>
                        <td><b>Rp <?= number_format($p['amount']); ?></b></td>

                        <td>
                            <a href="print_kwitansi.php?payment_id=<?= $p['id']; ?>" 
                               class="btn btn-primary btn-sm" target="_blank">
                                Cetak
                            </a>
                        </td>

                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- PAGINATION -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?= ($i==$page?'active':'') ?>">
                            <a class="page-link" href="?page=<?= $i; ?>&status=<?= $status_filter ?>">
                                <?= $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>

        </div>
    </div>

</div>
</body>
</html>
