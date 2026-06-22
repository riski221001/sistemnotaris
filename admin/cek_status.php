<?php
require_once "../config.php";
require_login();
require_admin();

csrf_token();

/* ============================================================
   PENGAMBILAN FILTER
============================================================ */
$status_filter     = $_GET['status']       ?? '';
$source_filter     = $_GET['source_type']  ?? '';
$process_filter    = $_GET['process']      ?? '';
$user_filter       = $_GET['user']         ?? '';
$start_date        = $_GET['start_date']   ?? '';
$end_date          = $_GET['end_date']     ?? '';

/* Dropdown data */
$source_types  = $pdo->query("SELECT * FROM source_types ORDER BY name")->fetchAll();
$institutions  = $pdo->query("SELECT * FROM institutions ORDER BY name")->fetchAll();
$users         = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

/* ============================================================
   PAGINATION
============================================================ */
$limit = 10;
$page  = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

/* ============================================================
   BUILD QUERY DINAMIS
============================================================ */
$where = [];
$params = [];

if ($status_filter != '') {
    $where[] = "d.status_bayar = ?";
    $params[] = $status_filter;
}

if ($source_filter != '') {
    $where[] = "d.source_type_id = ?";
    $params[] = $source_filter;
}

if ($process_filter != '') {
    $where[] = "d.proses = ?";
    $params[] = $process_filter;
}

if ($user_filter != '') {
    $where[] = "d.created_by = ?";
    $params[] = $user_filter;
}

if ($start_date != '') {
    $where[] = "d.tanggal_masuk >= ?";
    $params[] = $start_date;
}

if ($end_date != '') {
    $where[] = "d.tanggal_masuk <= ?";
    $params[] = $end_date;
}

$where_sql = count($where) ? "WHERE ".implode(" AND ", $where) : "";

/* ============================================================
   COUNT TOTAL
============================================================ */
$count = $pdo->prepare("
    SELECT COUNT(*)
    FROM documents d
    $where_sql
");
$count->execute($params);
$total_data = $count->fetchColumn();
$total_pages = ceil($total_data / $limit);

/* ============================================================
   DATA LIST
============================================================ */
$list = $pdo->prepare("
    SELECT d.*, s.name AS source_name, u.username
    FROM documents d
    JOIN source_types s ON s.id = d.source_type_id
    LEFT JOIN users u ON u.id = d.created_by
    $where_sql
    ORDER BY d.id DESC
    LIMIT $limit OFFSET $offset
");
$list->execute($params);
$documents = $list->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Cek Status Pembayaran</title>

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
                Cek Status Pembayaran
            </h3>

            <small class="text-muted">
                Monitoring status pembayaran berkas
            </small>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="bi bi-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- FILTER -->
    <div class="card card-custom mb-4">
        <div class="card-header bg-primary text-white py-3">
            <i class="bi bi-funnel"></i> Filter Data
        </div>
        <div class="card-body">

            <form method="GET" class="row g-3">

                <div class="col-md-2">
                    <label>Status Bayar</label>
                    <select name="status" class="form-control">
                        <option value="">-- Semua --</option>
                        <option value="LUNAS" <?= $status_filter=='LUNAS'?'selected':'' ?>>LUNAS</option>
                        <option value="DP" <?= $status_filter=='DP'?'selected':'' ?>>BELUM LUNAS</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Asal Berkas</label>
                    <select name="source_type" class="form-control">
                        <option value="">-- Semua --</option>
                        <?php foreach($source_types as $s): ?>
                            <option value="<?= $s['id']; ?>" <?= $source_filter==$s['id']?'selected':'' ?>>
                                <?= htmlspecialchars($s['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Proses (Lembaga)</label>
                    <select name="process" class="form-control">
                        <option value="">-- Semua --</option>
                        <?php foreach($institutions as $i): ?>
                            <option value="<?= htmlspecialchars($i['name']); ?>" <?= $process_filter==$i['name']?'selected':'' ?>>
                                <?= htmlspecialchars($i['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>User Input</label>
                    <select name="user" class="form-control">
                        <option value="">-- Semua --</option>
                        <?php foreach($users as $u): ?>
                            <option value="<?= $u['id']; ?>" <?= $user_filter==$u['id']?'selected':'' ?>>
                                <?= htmlspecialchars($u['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Tanggal Dari</label>
                    <input type="date" name="start_date" value="<?= $start_date ?>" class="form-control">
                </div>

                <div class="col-md-2">
                    <label>Tanggal Sampai</label>
                    <input type="date" name="end_date" value="<?= $end_date ?>" class="form-control">
                </div>

                <div class="col-12 mt-3 text-end">
                    <button class="btn btn-primary"><i class="bi bi-search"></i> Terapkan Filter</button>
                    <a href="cek_status.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                </div>

            </form>

        </div>
    </div>

    <!-- TABLE -->
    <div class="card card-custom">
        <div class="card-header bg-dark text-white py-3">
            <i class="bi bi-table"></i> Daftar Berkas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Tanggal</th>
                        <th>No Berkas</th>
                        <th>Nama Objek</th>
                        <th>Asal</th>
                        <th>Proses</th>
                        <th>User Input</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $no = $offset + 1; ?>
                    <?php foreach($documents as $d): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= date("d/m/Y", strtotime($d["tanggal_masuk"])); ?></td>
                            <td><?= htmlspecialchars($d["no_berkas"]); ?></td>
                            <td><?= htmlspecialchars($d["nama_objek"]); ?></td>
                            <td><?= htmlspecialchars($d["source_name"]); ?></td>
                            <td><?= htmlspecialchars($d["proses"]); ?></td>
                            <td><?= htmlspecialchars($d["username"]); ?></td>

                            <td>
                                <?php if ($d['status_bayar'] == 'LUNAS'): ?>
                                    <span class="badge bg-success">LUNAS</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">BELUM LUNAS</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                </table>
            </div>

            <!-- PAGINATION -->
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php for($i=1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i==$page?'active':'') ?>">
                            <a class="page-link"
                               href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])); ?>">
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
