<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config.php";
require_login();
require_admin();
csrf_check();

if (empty($_POST['document_id'])) {
    die("ID dokumen tidak valid");
}

$documentId = (int) $_POST['document_id'];

try {
    $pdo->beginTransaction();

    /* ============================
       1. HAPUS RECEIPTS
    ============================ */
    $stmt = $pdo->prepare("
        DELETE r FROM receipts r
        JOIN payments p ON p.id = r.payment_id
        WHERE p.document_id = ?
    ");
    $stmt->execute([$documentId]);

    /* ============================
       2. HAPUS PAYMENTS
    ============================ */
    $pdo->prepare("
        DELETE FROM payments
        WHERE document_id = ?
    ")->execute([$documentId]);

    /* ============================
       3. HAPUS DOCUMENT VERIFICATIONS
    ============================ */
    $pdo->prepare("
        DELETE FROM document_verifications
        WHERE document_id = ?
    ")->execute([$documentId]);

    /* ============================
       4. AMBIL document_institution_id
    ============================ */
    $stmt = $pdo->prepare("
        SELECT id
        FROM document_institutions
        WHERE document_id = ?
    ");
    $stmt->execute([$documentId]);
    $diIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($diIds)) {
        $in = implode(',', array_fill(0, count($diIds), '?'));

        /* ============================
           5. HAPUS STAGE DATE VALUES
        ============================ */
        $pdo->prepare("
            DELETE FROM stage_date_values
            WHERE document_institution_stage_id IN ($in)
        ")->execute($diIds);

        /* ============================
           6. HAPUS STAGE DOC VALUES
        ============================ */
        $pdo->prepare("
            DELETE FROM stage_doc_values
            WHERE document_institution_stage_id IN ($in)
        ")->execute($diIds);

        /* ============================
           7. HAPUS STAGE PROGRESS
        ============================ */
        $pdo->prepare("
            DELETE FROM document_institution_stage_progress
            WHERE document_institution_id IN ($in)
        ")->execute($diIds);
    }

    /* ============================
       8. HAPUS DOCUMENT INSTITUTIONS
    ============================ */
    $pdo->prepare("
        DELETE FROM document_institutions
        WHERE document_id = ?
    ")->execute([$documentId]);

    /* ============================
       9. HAPUS DOCUMENTS (PARENT)
    ============================ */
    $stmt = $pdo->prepare("
        DELETE FROM documents
        WHERE id = ?
    ");
    $stmt->execute([$documentId]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Dokumen tidak ditemukan atau sudah dihapus");
    }

    $pdo->commit();
    header("Location: daftar_berkas.php?msg=deleted");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal menghapus berkas: " . $e->getMessage());
}
