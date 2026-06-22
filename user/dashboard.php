<?php
require_once "../config.php";
require_login();
require_user();

$userId = $_SESSION['user_id'];

/* ============================================================
   HITUNG BERKAS YANG PERLU DIVERIFIKASI USER
============================================================ */
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT d.id)
    FROM documents d
    JOIN file_verifications fv
        ON fv.source_type_id = d.source_type_id
       AND fv.verified_by = ?
    LEFT JOIN document_verifications dv
        ON dv.document_id = d.id
       AND dv.file_verification_id = fv.id
    WHERE dv.status IS NULL
");
$stmt->execute([$userId]);
$pendingVerification = $stmt->fetchColumn();

/* ============================================================
   STATISTIK DASHBOARD
============================================================ */

// Total Berkas
$stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE created_by = ?");
$stmt->execute([$userId]);
$totalBerkas = $stmt->fetchColumn();

// Status Pembayaran (Lunas vs DP/Belum Lunas)
$stmt = $pdo->prepare("
    SELECT status_bayar, COUNT(*) as count 
    FROM documents 
    WHERE created_by = ? 
    GROUP BY status_bayar
");
$stmt->execute([$userId]);
$statusBayarData = $stmt->fetchAll();
$lunas = 0; $belum = 0;
foreach($statusBayarData as $row) {
    if($row['status_bayar'] === 'LUNAS') $lunas = $row['count'];
    else $belum += $row['count'];
}

// Asal Berkas
$stmt = $pdo->prepare("
    SELECT s.name, COUNT(d.id) as count 
    FROM documents d 
    JOIN source_types s ON d.source_type_id = s.id 
    WHERE d.created_by = ? 
    GROUP BY s.id
");
$stmt->execute([$userId]);
$asalBerkasData = $stmt->fetchAll();

$asalLabels = [];
$asalCounts = [];
foreach($asalBerkasData as $row) {
    $asalLabels[] = $row['name'];
    $asalCounts[] = $row['count'];
}

// Dokumen Masuk per Bulan (Tahun Ini)
$stmt = $pdo->prepare("
    SELECT MONTH(tanggal_masuk) as bulan, COUNT(*) as count 
    FROM documents 
    WHERE created_by = ? AND YEAR(tanggal_masuk) = YEAR(CURDATE())
    GROUP BY MONTH(tanggal_masuk)
    ORDER BY bulan ASC
");
$stmt->execute([$userId]);
$bulanData = $stmt->fetchAll();

$bulanLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$bulanCounts = array_fill(0, 12, 0);
foreach($bulanData as $row) {
    if($row['bulan']) {
        $bulanCounts[(int)$row['bulan'] - 1] = $row['count'];
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User - Sistem Notaris</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background-color: #f4f6f9;
        }
        .stat-card {
            border-radius: 12px;
            color: white;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
        }
        .stat-card i {
            font-size: 50px;
            opacity: 0.3;
            position: absolute;
            right: 20px;
            bottom: -10px;
        }
        .stat-card .info {
            z-index: 2;
        }
        .stat-card .info h3 {
            margin: 0;
            font-size: 32px;
            font-weight: bold;
        }
        .stat-card .info p {
            margin: 0;
            font-size: 16px;
        }
        
        .chart-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            height: 100%;
        }

        .clock-box {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .clock-box .time-info h5 {
            margin: 0;
            font-weight: bold;
            color: #333;
        }
        .clock-box .time-info small {
            color: #777;
        }
        #clock {
            font-size: 24px;
            font-weight: bold;
            color: #0d6efd;
            background: #e9ecef;
            padding: 5px 15px;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<?php include "sidebar.php"; ?>

<!-- CONTENT -->
<div class="content">

    <!-- TOPBAR -->
    <div class="topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Dashboard User</h3>
            <small class="text-muted">Ringkasan statistik data notaris</small>
        </div>
    </div>

    <!-- WIDGET TANGGAL & JAM -->
    <div class="clock-box">
        <div class="time-info">
            <h5 id="date"></h5>
            <small>Selamat datang kembali, <?= e($_SESSION['name']) ?>!</small>
        </div>
        <div id="clock"></div>
    </div>

    <!-- STATISTIK SINGKAT -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary">
                <div class="info">
                    <h3><?= $totalBerkas ?></h3>
                    <p>Total Berkas</p>
                </div>
                <i class="bi bi-folder-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success">
                <div class="info">
                    <h3><?= $lunas ?></h3>
                    <p>Pembayaran Lunas</p>
                </div>
                <i class="bi bi-check-circle-fill"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning text-dark">
                <div class="info">
                    <h3><?= $belum ?></h3>
                    <p>Belum Lunas / DP</p>
                </div>
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-danger">
                <div class="info">
                    <h3><?= $pendingVerification ?></h3>
                    <p>Verifikasi Tertunda</p>
                </div>
                <i class="bi bi-exclamation-circle-fill"></i>
            </div>
        </div>
    </div>

    <!-- GRAFIK -->
    <div class="row g-4 mb-4">
        <!-- Grafik Tren Berkas Masuk -->
        <div class="col-md-8">
            <div class="chart-box">
                <h5 class="fw-bold mb-4">Tren Berkas Masuk (Tahun Ini)</h5>
                <canvas id="lineChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Grafik Asal Berkas -->
        <div class="col-md-4">
            <div class="chart-box">
                <h5 class="fw-bold mb-4">Distribusi Asal Berkas</h5>
                <canvas id="doughnutChart" height="200"></canvas>
            </div>
        </div>
    </div>

</div>

<!-- SCRIPT GRAFIK & JAM -->
<script>
// Data Grafik Garis (Tren Berkas Masuk)
const ctxLine = document.getElementById('lineChart').getContext('2d');
const lineChart = new Chart(ctxLine, {
    type: 'line',
    data: {
        labels: <?= json_encode($bulanLabels) ?>,
        datasets: [{
            label: 'Jumlah Berkas Masuk',
            data: <?= json_encode($bulanCounts) ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// Data Grafik Doughnut (Asal Berkas)
const ctxDoughnut = document.getElementById('doughnutChart').getContext('2d');
const doughnutChart = new Chart(ctxDoughnut, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($asalLabels) ?>,
        datasets: [{
            data: <?= json_encode($asalCounts) ?>,
            backgroundColor: [
                '#198754', '#ffc107', '#dc3545', '#0dcaf0', '#6f42c1', '#fd7e14'
            ],
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});

// Jam Realtime
function updateClock() {
    const now = new Date();
    const options = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
    document.getElementById('date').innerText = now.toLocaleDateString('id-ID', options);

    let h = String(now.getHours()).padStart(2, '0');
    let m = String(now.getMinutes()).padStart(2, '0');
    let s = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('clock').innerText = `${h}:${m}:${s}`;
}
setInterval(updateClock, 1000);
updateClock();
</script>

</body>
</html>
