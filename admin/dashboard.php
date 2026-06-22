<?php
require_once "../config.php";

require_login();
require_admin();

/*
|--------------------------------------------------------------------------
| QUERY STATISTIK
|--------------------------------------------------------------------------
*/

$totalDocuments = $pdo->query("
    SELECT COUNT(*) FROM documents
")->fetchColumn();

$totalUsers = $pdo->query("
    SELECT COUNT(*) FROM users
")->fetchColumn();

$totalPending = $pdo->query("
    SELECT COUNT(*) 
    FROM document_institutions
    WHERE status='pending'
")->fetchColumn();

$totalCompleted = $pdo->query("
    SELECT COUNT(*) 
    FROM document_institutions
    WHERE status='completed'
")->fetchColumn();

/*
|--------------------------------------------------------------------------
| GRAFIK BERKAS PER BULAN
|--------------------------------------------------------------------------
*/

$chartQuery = $pdo->query("
    SELECT 
        MONTH(created_at) as bulan,
        COUNT(*) as total
    FROM documents
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");

$chartLabels = [];
$chartData = [];

while($row = $chartQuery->fetch()){

    $bulan = DateTime::createFromFormat(
        '!m',
        $row['bulan']
    )->format('F');

    $chartLabels[] = $bulan;
    $chartData[] = $row['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <title>Dashboard Admin</title>

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        body{
            background:#f4f7fb;
            font-family:'Segoe UI',sans-serif;
            overflow-x:hidden;
        }

        .sidebar{
            width:260px;
            height:100vh;
            position:fixed;
            background:#111827;
            color:white;
            padding:20px;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
        }

        .brand{
            font-size:22px;
            font-weight:bold;
            margin-bottom:30px;
        }

        .brand i{
            margin-right:10px;
        }

        .menu-item{
            display:flex;
            align-items:center;
            gap:12px;
            color:#d1d5db;
            text-decoration:none;
            padding:12px 15px;
            border-radius:12px;
            margin-bottom:8px;
            transition:.2s;
        }

        .menu-item:hover,
        .menu-item.active{
            background:#2563eb;
            color:white;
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

        .stat-card{
            border:none;
            border-radius:20px;
            padding:25px;
            color:white;
            box-shadow:0 5px 15px rgba(0,0,0,.08);
        }

        .stat-icon{
            font-size:40px;
            opacity:.8;
        }

        .chart-card{
            background:white;
            border-radius:20px;
            padding:25px;
            margin-top:25px;
            box-shadow:0 4px 15px rgba(0,0,0,.05);
        }

    </style>

</head>
<body>

<?php include "sidebar.php"; ?>

<div class="content">

    <!-- TOPBAR -->
    <div class="topbar d-flex justify-content-between align-items-center">

        <div>
            <h3 class="fw-bold mb-1">
                Dashboard Admin
            </h3>

            <div class="text-muted">
                Selamat datang kembali,
                <?= e($_SESSION['name']); ?>
            </div>
        </div>

        <div class="text-end">

            <div id="today-date"></div>

            <div class="fw-bold fs-5" id="live-clock"></div>

        </div>

    </div>

    <!-- STATISTIK -->
    <div class="row g-4">

        <div class="col-md-3">

            <div class="stat-card bg-primary">

                <div class="d-flex justify-content-between">

                    <div>
                        <h5>Total Berkas</h5>
                        <h2><?= $totalDocuments; ?></h2>
                    </div>

                    <i class="bi bi-folder stat-icon"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-success">

                <div class="d-flex justify-content-between">

                    <div>
                        <h5>Total User</h5>
                        <h2><?= $totalUsers; ?></h2>
                    </div>

                    <i class="bi bi-people stat-icon"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-warning text-dark">

                <div class="d-flex justify-content-between">

                    <div>
                        <h5>Pending</h5>
                        <h2><?= $totalPending; ?></h2>
                    </div>

                    <i class="bi bi-hourglass stat-icon"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-danger">

                <div class="d-flex justify-content-between">

                    <div>
                        <h5>Selesai</h5>
                        <h2><?= $totalCompleted; ?></h2>
                    </div>

                    <i class="bi bi-check-circle stat-icon"></i>

                </div>

            </div>

        </div>

    </div>

    <!-- GRAFIK -->
    <div class="chart-card">

        <h5 class="fw-bold mb-4">
            Grafik Berkas per Bulan
        </h5>

        <canvas id="myChart"></canvas>

    </div>
 
</div>

 

<script>

/*
|--------------------------------------------------------------------------
| TANGGAL
|--------------------------------------------------------------------------
*/

document.getElementById("today-date").innerHTML =
    new Date().toLocaleDateString("id-ID", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric"
    });

/*
|--------------------------------------------------------------------------
| CLOCK
|--------------------------------------------------------------------------
*/

function updateClock(){

    const now = new Date();

    const jam =
        now.getHours().toString().padStart(2, "0");

    const menit =
        now.getMinutes().toString().padStart(2, "0");

    const detik =
        now.getSeconds().toString().padStart(2, "0");

    document.getElementById("live-clock")
        .innerHTML = `${jam}:${menit}:${detik}`;
}

setInterval(updateClock, 1000);

updateClock();

/*
|--------------------------------------------------------------------------
| CHART
|--------------------------------------------------------------------------
*/

const ctx =
    document.getElementById('myChart');

new Chart(ctx, {

    type: 'bar',

    data: {

        labels:
            <?= json_encode($chartLabels); ?>,

        datasets: [{

            label: 'Jumlah Berkas',

            data:
                <?= json_encode($chartData); ?>,

            borderWidth: 1

        }]
    },

    options: {

        responsive: true,

        plugins: {

            legend: {
                display: true
            }
        }
    }
});

</script>

</body>
</html>