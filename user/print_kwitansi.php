<?php
require_once "../config.php";
require_login();
require_user();

if (!isset($_GET['payment_id'])) {
    die("ID Pembayaran tidak ditemukan.");
}

$payment_id = intval($_GET['payment_id']);

$stmt = $pdo->prepare("
    SELECT p.*, r.receipt_no, d.no_berkas, d.nama_objek, d.cost_amount, d.dp_amount, d.tanggal_masuk, d.status_bayar, s.name AS source_name
    FROM payments p
    JOIN documents d ON d.id = p.document_id
    JOIN source_types s ON s.id = d.source_type_id
    LEFT JOIN receipts r ON r.payment_id = p.id
    WHERE p.id=? AND p.created_by=?
");
$stmt->execute([$payment_id, $_SESSION['user_id']]);
$pay = $stmt->fetch();

if (!$pay) {
    die("Data pembayaran tidak ditemukan.");
}

$doc = $pay;

// format tanggal masuk dd/mm/YYYY
$tgl_masuk = $doc['tanggal_masuk'] ? date("d/m/Y", strtotime($doc['tanggal_masuk'])) : "-";

// ambil DP dan biaya total dokumen
$cost_amount = is_numeric($doc['cost_amount']) ? (float)$doc['cost_amount'] : 0.0;
$status      = $doc['status_bayar'] ?? '';
$payment_amount = (float)$pay['amount'];
$payment_type = $pay['payment_type'];
$receipt_no = $pay['receipt_no'] ?: '-';

// Hitung total terbayar untuk mengetahui sisa keseluruhan
$sum = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE document_id=?");
$sum->execute([$doc['document_id']]);
$total_paid = (float)$sum->fetchColumn();
$selisih = $cost_amount - $total_paid;

$user_name = $_SESSION['name'] ?? '-';

// helper formatting rupiah
function rp($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kwitansi - <?= e($doc['no_berkas']); ?></title>

    <!-- Bootstrap untuk tombol/preview, tetapi kwitansi sendiri menggunakan monospace -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        /* PAGE -> landscape untuk print */
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        /* Body area */
        body {
            background: #f8f9fa;
            font-family: "Courier New", Courier, monospace; /* dot-matrix friendly */
            font-size: 12px;
            line-height: 1.3;
            color: #000;
        }

        .kwitansi {
            background: #fff;
            padding: 18px;
            border: 1px solid #333;
            width: 100%;
            box-sizing: border-box;
            max-width: 1200px; /* tampil rapi di layar */
            margin: 12px auto;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .sub {
            text-align: center;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .info-table td {
            padding: 6px 8px;
            vertical-align: top;
        }

        .amount-table td {
            padding: 6px 8px;
        }

        .signature {
            margin-top: 30px;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }

        .signature .right {
            text-align: center;
            min-width: 300px;
        }

        .no-print { margin-top: 14px; text-align:center; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .kwitansi { border: none; box-shadow: none; }
        }

        /* small dotted signature line */
        .sig-line { display:inline-block; border-top:1px dotted #000; padding-top:10px; margin-top:24px; min-width:220px; }
    </style>
</head>
<body>

<div class="kwitansi">

    <div class="title">Kwitansi Pembayaran - <?= e($payment_type) ?></div>
    <div class="sub">No. Kwitansi: <?= e($receipt_no) ?> | Sistem Notaris</div>

    <table class="info-table" width="100%">
        <tr>
            <td width="18%"><strong>Tanggal Masuk</strong></td>
            <td width="32%">: <?= e($tgl_masuk); ?></td>

            <td width="18%"><strong>No. Berkas</strong></td>
            <td width="32%">: <?= e($doc['no_berkas']); ?></td>
        </tr>

        <tr>
            <td><strong>Nama Objek</strong></td>
            <td>: <?= e($doc['nama_objek']); ?></td>

            <td><strong>Asal Berkas</strong></td>
            <td>: <?= e($doc['source_name']); ?></td>
        </tr>

        <tr>
            <td><strong>Tipe Bayar</strong></td>
            <td>: <?= e($payment_type); ?></td>

            <td><strong>Status Dokumen</strong></td>
            <td>: 
                <?php if ($status === 'LUNAS'): ?>
                    <span style="font-weight:bold;">LUNAS</span>
                <?php else: ?>
                    <span style="font-weight:bold;">BELUM LUNAS</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <hr style="margin:10px 0 12px 0;">

    <table class="amount-table" width="100%">
        <tr>
            <td width="30%"><strong>Tanggal Bayar</strong></td>
            <td width="70%">: <?= ($pay['payment_date'] && $pay['payment_date']!=='0000-00-00') ? date("d/m/Y", strtotime($pay['payment_date'])) : '-' ?></td>
        </tr>
        <tr>
            <td><strong>Nominal Dibayarkan</strong></td>
            <td>: <strong style="font-size: 14px;"><?= rp($payment_amount); ?></strong></td>
        </tr>

        <tr>
            <td colspan="2"><hr style="border-top: 1px dashed #ccc; margin: 8px 0;"></td>
        </tr>

        <tr>
            <td><strong>Total Biaya Dokumen</strong></td>
            <td>: <?= rp($cost_amount); ?></td>
        </tr>

        <tr>
            <td><strong>Sisa Tagihan (Selisih)</strong></td>
            <td>: <strong><?= rp(max(0, $selisih)); ?></strong></td>
        </tr>
    </table>

    <hr style="margin:12px 0;">

    <?php if ($status === 'LUNAS'): ?>
        <div style="padding:8px; border:1px solid #0a7a0a; background:#eaf6ea; font-weight:bold;">
            Pembayaran telah lunas. Terima kasih.
        </div>
    <?php else: ?>
        <div style="padding:8px; border:1px solid #b07a00; background:#fff6e6; font-weight:bold;">
            Pembayaran belum lunas. Sisa bayar: <?= rp($selisih); ?>
        </div>
    <?php endif; ?>

    <div class="signature">
        <div class="left">
            <div><strong>Keterangan:</strong></div>
            <div style="margin-top:8px; font-size:12px;">
                <?= nl2br(e($doc['notes'] ?? '')); ?>
            </div>
        </div>

        <div class="right">
            <div>......................., <?= date("d/m/Y"); ?></div>
            <div style="height:56px;"></div>
            <div class="sig-line"><?= e($user_name); ?></div>
            <div>Petugas</div>
        </div>
    </div>

</div>

<div class="no-print">
    <a href="cetak_kwitansi.php" class="btn btn-secondary">Kembali</a>
    <button onclick="window.print()" class="btn btn-primary">Print</button>
</div>

</body>
</html>
