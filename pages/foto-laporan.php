<?php

require __DIR__ . '/../includes/session.php';

$reportIdInput = $_GET['id'] ?? '';
$reportId = is_scalar($reportIdInput)
    ? filter_var((string) $reportIdInput, FILTER_VALIDATE_INT)
    : false;

if ($reportId === false || $reportId < 1) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

require __DIR__ . '/../config/koneksi.php';

$photoStatement = $pdo->prepare(
    'SELECT reports.photo_path, reports.user_id, reports.status
     FROM reports
     WHERE reports.id = :id
     LIMIT 1'
);
$photoStatement->execute(['id' => $reportId]);
$report = $photoStatement->fetch();

if (!$report || !is_string($report['photo_path'])) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$isAuthenticated = isset($_SESSION['user_id']);
$isAdmin = $isAuthenticated && ($_SESSION['user_role'] ?? 'user') === 'admin';
$isOwner = $isAuthenticated && (int) $report['user_id'] === (int) $_SESSION['user_id'];
$publicStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];
$isPublicReport = in_array($report['status'], $publicStatuses, true);

if (!$isPublicReport && !$isAdmin && !$isOwner) {
    http_response_code($isAuthenticated ? 403 : 404);
    exit('Foto tidak tersedia.');
}

if (!preg_match('/\Auploads\/reports\/([a-f0-9]{32}\.(?:jpg|png|webp))\z/', $report['photo_path'], $matches)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$uploadDirectory = realpath(__DIR__ . '/../uploads/reports');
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
header('Content-Disposition: inline; filename="evidence.' . $extension . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

if (readfile($filePath) === false) {
    error_log('SAFEZONE could not stream public report evidence: ' . $filePath);
}
