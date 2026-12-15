<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    exit('Akses admin diperlukan.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!safezoneValidCsrfToken($_POST['csrf_token'] ?? null)) {
    safezoneSetFlash('error', 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    header('Location: ../admin/index.php');
    exit;
}

$reportIdInput = $_POST['report_id'] ?? '';
$reportId = is_scalar($reportIdInput)
    ? filter_var((string) $reportIdInput, FILTER_VALIDATE_INT)
    : false;
$newStatus = isset($_POST['new_status']) && is_string($_POST['new_status'])
    ? $_POST['new_status']
    : '';
$note = isset($_POST['note']) && is_string($_POST['note']) ? trim($_POST['note']) : '';

$allowedTransitions = [
    'pending_verification' => ['verified', 'rejected'],
    'verified' => ['forwarded', 'completed'],
    'forwarded' => ['in_progress', 'completed'],
    'in_progress' => ['completed'],
];
$statusLabels = [
    'verified' => 'Terverifikasi',
    'forwarded' => 'Diteruskan',
    'in_progress' => 'Sedang ditangani',
    'completed' => 'Selesai',
    'rejected' => 'Ditolak',
];

if ($reportId === false || $reportId < 1 || mb_strlen($note, 'UTF-8') < 10 || mb_strlen($note, 'UTF-8') > 1000) {
    safezoneSetFlash('error', 'Pilih laporan yang valid dan isi catatan minimal 10 karakter.');
    header('Location: ../admin/index.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

try {
    $pdo->beginTransaction();

    $findReport = $pdo->prepare('SELECT status FROM reports WHERE id = :id FOR UPDATE');
    $findReport->execute(['id' => $reportId]);
    $report = $findReport->fetch();

    if (!$report) {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Laporan tidak ditemukan.');
        header('Location: ../admin/index.php');
        exit;
    }

    $currentStatus = $report['status'];
    if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Perubahan status tidak sesuai dengan alur laporan.');
        header('Location: ../admin/index.php');
        exit;
    }

    $updateReport = $pdo->prepare(
        'UPDATE reports
         SET status = :status, rejection_reason = :rejection_reason
         WHERE id = :id'
    );
    $updateReport->execute([
        'status' => $newStatus,
        'rejection_reason' => $newStatus === 'rejected' ? $note : null,
        'id' => $reportId,
    ]);

    $insertHistory = $pdo->prepare(
        'INSERT INTO report_status_history
            (report_id, changed_by, old_status, new_status, note)
         VALUES
            (:report_id, :changed_by, :old_status, :new_status, :note)'
    );
    $insertHistory->execute([
        'report_id' => $reportId,
        'changed_by' => (int) $_SESSION['user_id'],
        'old_status' => $currentStatus,
        'new_status' => $newStatus,
        'note' => $note,
    ]);

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('SAFEZONE report status update failed: ' . $exception->getMessage());
    safezoneSetFlash('error', 'Pembaruan status belum dapat disimpan. Silakan coba lagi.');
    header('Location: ../admin/index.php');
    exit;
}

safezoneSetFlash('success', 'Status laporan diperbarui: ' . ($statusLabels[$newStatus] ?? 'Status baru') . '.');
header('Location: ../admin/index.php');
exit;
