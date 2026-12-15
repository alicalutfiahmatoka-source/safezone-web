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
    header('Location: ../admin/komentar.php');
    exit;
}

$commentIdInput = $_POST['comment_id'] ?? '';
$commentId = is_scalar($commentIdInput)
    ? filter_var((string) $commentIdInput, FILTER_VALIDATE_INT)
    : false;
$newStatus = isset($_POST['new_status']) && is_string($_POST['new_status'])
    ? $_POST['new_status']
    : '';

if ($commentId === false || $commentId < 1 || !in_array($newStatus, ['approved', 'rejected'], true)) {
    safezoneSetFlash('error', 'Komentar atau tindakan moderasi tidak valid.');
    header('Location: ../admin/komentar.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$publicStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];

try {
    $pdo->beginTransaction();

    $commentStatement = $pdo->prepare(
        'SELECT report_comments.status, report_comments.report_id
         FROM report_comments
         WHERE report_comments.id = :id
         FOR UPDATE'
    );
    $commentStatement->execute(['id' => $commentId]);
    $comment = $commentStatement->fetch();

    if (!$comment) {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Komentar tidak ditemukan.');
        header('Location: ../admin/komentar.php');
        exit;
    }

    $allowedTransitions = [
        'pending' => ['approved', 'rejected'],
        'approved' => ['rejected'],
    ];
    if (!in_array($newStatus, $allowedTransitions[$comment['status']] ?? [], true)) {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Perubahan status komentar tidak sesuai.');
        header('Location: ../admin/komentar.php');
        exit;
    }

    if ($newStatus === 'approved') {
        $reportStatement = $pdo->prepare(
            'SELECT status FROM reports WHERE id = :id FOR UPDATE'
        );
        $reportStatement->execute(['id' => $comment['report_id']]);
        $reportStatus = $reportStatement->fetchColumn();

        if (!is_string($reportStatus) || !in_array($reportStatus, $publicStatuses, true)) {
            $pdo->rollBack();
            safezoneSetFlash('error', 'Komentar tidak dapat ditampilkan karena laporan belum dipublikasikan.');
            header('Location: ../admin/komentar.php');
            exit;
        }
    }

    $updateComment = $pdo->prepare(
        'UPDATE report_comments
         SET status = :status, moderated_by = :moderated_by, moderated_at = CURRENT_TIMESTAMP
         WHERE id = :id'
    );
    $updateComment->execute([
        'status' => $newStatus,
        'moderated_by' => (int) $_SESSION['user_id'],
        'id' => $commentId,
    ]);
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('SAFEZONE comment moderation failed: ' . $exception->getMessage());
    safezoneSetFlash('error', 'Komentar belum dapat diperbarui. Silakan coba lagi.');
    header('Location: ../admin/komentar.php');
    exit;
}

$message = $newStatus === 'approved'
    ? 'Komentar disetujui dan ditampilkan pada laporan.'
    : ($comment['status'] === 'approved'
        ? 'Komentar disembunyikan dari publik.'
        : 'Komentar ditolak.');
safezoneSetFlash('success', $message);
header('Location: ../admin/komentar.php');
exit;
