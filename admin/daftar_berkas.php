<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ============================================================
   PAGINATION + SEARCH
============================================================ */
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$keyword = trim($_GET['keyword'] ?? "");

/* ============================================================
   WHERE (SEARCH)
============================================================ */
$where  = [];
$params = [];

if ($keyword !== "") {
    $where[] = "(
        d.no_berkas LIKE ?
        OR d.nama_pemohon LIKE ?
        OR d.nama_objek LIKE ?
        OR d.lokasi LIKE ?
        OR d.tujuan_proses LIKE ?
        OR u.name LIKE ?
        OR i.name LIKE ?
    )";
    for ($i = 0; $i < 7; $i++) {
        $params[] = "%$keyword%";
    }
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* ============================================================
   COUNT DATA
============================================================ */
$countStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT d.id)
    FROM documents d
    LEFT JOIN users u ON u.id = d.created_by
    LEFT JOIN document_institutions di ON di.document_id = d.id
    LEFT JOIN institutions i ON i.id = di.institution_id
    $whereSql
");
$countStmt->execute($params);
$total_data  = $countStmt->fetchColumn();
$total_pages = ceil($total_data / $limit);

/* ============================================================
   AMBIL DATA BERKAS
============================================================ */
$docs = $pdo->prepare("
    SELECT 
        d.*,
        s.name AS source_name,
        u.name AS user_input,
        GROUP_CONCAT(DISTINCT i.name SEPARATOR ', ') AS institutions
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    LEFT JOIN users u ON u.id = d.created_by
    LEFT JOIN document_institutions di ON di.document_id = d.id
    LEFT JOIN institutions i ON i.id = di.institution_id
    $whereSql
    GROUP BY d.id
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$docs->execute($params);
$documents = $docs->fetchAll();

/* ============================================================
   MAP STATUS VERIFIKASI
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
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Daftar Berkas - Admin</title>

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
                Daftar Seluruh Berkas
            </h3>

            <small class="text-muted">
                Monitoring seluruh berkas dari semua user
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- SEARCH -->
    <div class="card card-custom mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-8">
                    <input type="text" name="keyword" class="form-control"
                           placeholder="Cari no berkas / pemohon / objek / lembaga / user..."
                           value="<?= e($keyword); ?>">
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                </div>
                <div class="col-md-2 d-grid">
                    <a href="daftar_berkas.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Data Berkas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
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
                <th>Proses (Lembaga)</th>
                <th>Status Verifikasi</th>
                <th>User Input</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
        <?php $no = $offset + 1; ?>
        <?php foreach ($documents as $d): ?>
            <?php
                $tgl = date("d/m/Y", strtotime($d['tanggal_masuk']));
                $dp  = $d['dp_amount'] ?: 0;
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
                    <a href="verifikasi_detail.php?document_id=<?= $d['id']; ?>">
                        <?= $verificationMap[$d['id']] ?? '-' ?>
                    </a>
                </td>
                <td><?= e($d['user_input'] ?: '-'); ?></td>
                <td><?= e($d['keterangan'] ?: '-'); ?></td>
                <td class="text-center">
                <form action="hapus_berkas.php" method="POST"
                      onsubmit="return confirm('Yakin hapus seluruh berkas dan prosesnya?')">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="document_id" value="<?= $d['id']; ?>">
                    <button class="btn btn-danger btn-sm" title="Hapus">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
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
                    <a class="page-link"
                       href="?page=<?= $i; ?>&keyword=<?= urlencode($keyword); ?>">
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
