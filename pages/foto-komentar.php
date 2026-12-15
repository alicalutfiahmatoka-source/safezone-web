<?php

require __DIR__ . '/../includes/session.php';

$commentIdInput = $_GET['id'] ?? '';
$commentId = is_scalar($commentIdInput)
    ? filter_var((string) $commentIdInput, FILTER_VALIDATE_INT)
    : false;

if ($commentId === false || $commentId < 1) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

require __DIR__ . '/../config/koneksi.php';

$photoStatement = $pdo->prepare(
    'SELECT report_comments.photo_path, report_comments.user_id,
            report_comments.status AS comment_status, reports.status AS report_status
     FROM report_comments
     INNER JOIN reports ON reports.id = report_comments.report_id
     WHERE report_comments.id = :id
     LIMIT 1'
);
$photoStatement->execute(['id' => $commentId]);
$comment = $photoStatement->fetch();

if (!$comment || !is_string($comment['photo_path'])) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$isAuthenticated = isset($_SESSION['user_id']);
$isAdmin = $isAuthenticated && ($_SESSION['user_role'] ?? 'user') === 'admin';
$isOwner = $isAuthenticated && (int) $comment['user_id'] === (int) $_SESSION['user_id'];
$publicReportStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];
$isPublic = $comment['comment_status'] === 'approved'
    && in_array($comment['report_status'], $publicReportStatuses, true);

if (!$isAdmin && !$isOwner && !$isPublic) {
    http_response_code($isAuthenticated ? 403 : 404);
    exit('Foto tidak tersedia.');
}

if (!preg_match('/\Auploads\/comments\/([a-f0-9]{32}\.(?:jpg|png|webp))\z/', $comment['photo_path'], $matches)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$uploadDirectory = realpath(__DIR__ . '/../uploads/comments');
$filePath = $uploadDirectory === false
    ? false
    : realpath($uploadDirectory . DIRECTORY_SEPARATOR . $matches[1]);
$directoryPrefix = $uploadDirectory === false
    ? ''
    : rtrim($uploadDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

if (
    $filePath === false
    || $directoryPrefix === ''
    || stripos($filePath, $directoryPrefix) !== 0
    || !is_file($filePath)
    || !is_readable($filePath)
) {
    http_response_code(404);
    exit('Foto tidak tersedia.');
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$contentTypes = [
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];

header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="comment-evidence.' . $extension . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

if (readfile($filePath) === false) {
    error_log('SAFEZONE could not stream comment evidence: ' . $filePath);
}
