<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? 'user') !== 'user') {
    safezoneSetFlash('error', 'Masuk dengan akun pelapor untuk menulis komentar.');
    header('Location: ../pages/masuk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!safezoneValidCsrfToken($_POST['csrf_token'] ?? null)) {
    safezoneSetFlash('error', 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    header('Location: ../index.php');
    exit;
}

$reportIdInput = $_POST['report_id'] ?? '';
$reportId = is_scalar($reportIdInput)
    ? filter_var((string) $reportIdInput, FILTER_VALIDATE_INT)
    : false;
$body = isset($_POST['body']) && is_string($_POST['body']) ? trim($_POST['body']) : '';

if ($reportId === false || $reportId < 1) {
    safezoneSetFlash('error', 'Laporan yang dipilih tidak valid.');
    header('Location: ../index.php');
    exit;
}

$reportUrl = '../pages/detail-laporan.php?id=' . (int) $reportId . '#komentar';
if (mb_strlen($body, 'UTF-8') < 2 || mb_strlen($body, 'UTF-8') > 2000) {
    safezoneSetFlash('error', 'Komentar harus berisi 2–2.000 karakter.');
    header('Location: ' . $reportUrl);
    exit;
}

$fail = static function (string $message) use ($reportUrl): void {
    safezoneSetFlash('error', $message);
    header('Location: ' . $reportUrl);
    exit;
};

require __DIR__ . '/../config/koneksi.php';

$publicStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];
$reportStatement = $pdo->prepare('SELECT status FROM reports WHERE id = :id LIMIT 1');
$reportStatement->execute(['id' => $reportId]);
$reportStatus = $reportStatement->fetchColumn();

if (!is_string($reportStatus) || !in_array($reportStatus, $publicStatuses, true)) {
    $fail('Komentar hanya dapat ditulis pada laporan yang sudah dipublikasikan.');
}

$photoPath = null;
$uploadedFilePath = null;
$photo = $_FILES['photo'] ?? null;

if ($photo !== null) {
    if (!is_array($photo) || !isset($photo['error']) || !is_int($photo['error'])) {
        $fail('Data foto tidak valid. Silakan pilih ulang foto.');
    }

    if ($photo['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($photo['error'] !== UPLOAD_ERR_OK) {
            $fail($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran foto melewati batas server. Pilih foto maksimal 5 MB.'
                : 'Foto gagal diunggah. Silakan pilih ulang foto.');
        }

        if (
            !isset($photo['tmp_name'], $photo['size'])
            || !is_string($photo['tmp_name'])
            || !is_uploaded_file($photo['tmp_name'])
            || !is_int($photo['size'])
            || $photo['size'] < 1
            || $photo['size'] > 5 * 1024 * 1024
        ) {
            $fail('Foto tidak valid atau ukurannya melebihi 5 MB.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($photo['tmp_name']);
        $imageInfo = @getimagesize($photo['tmp_name']);
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (
            !is_string($mimeType)
            || !isset($allowedTypes[$mimeType])
            || $imageInfo === false
            || ($imageInfo['mime'] ?? null) !== $mimeType
            || (int) $imageInfo[0] < 1
            || (int) $imageInfo[1] < 1
            || (int) $imageInfo[0] * (int) $imageInfo[1] > 40000000
        ) {
            $fail('Gunakan foto JPG, PNG, atau WebP yang valid.');
        }

        $uploadDirectory = __DIR__ . '/../uploads/comments';
        if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            error_log('SAFEZONE could not create the comment upload directory.');
            $fail('Foto belum dapat disimpan karena folder upload tidak tersedia.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
        $uploadedFilePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

        if (!@move_uploaded_file($photo['tmp_name'], $uploadedFilePath)) {
            error_log('SAFEZONE could not store an uploaded comment photo.');
            $uploadedFilePath = null;
            $fail('Foto tidak dapat disimpan. Silakan coba lagi.');
        }

        $photoPath = 'uploads/comments/' . $fileName;
    }
}

try {
    $insertComment = $pdo->prepare(
        "INSERT INTO report_comments (report_id, user_id, body, photo_path, status)
         VALUES (:report_id, :user_id, :body, :photo_path, 'pending')"
    );
    $insertComment->execute([
        'report_id' => $reportId,
        'user_id' => (int) $_SESSION['user_id'],
        'body' => $body,
        'photo_path' => $photoPath,
    ]);
} catch (PDOException $exception) {
    if ($uploadedFilePath !== null && is_file($uploadedFilePath) && !unlink($uploadedFilePath)) {
        error_log('SAFEZONE could not remove an orphaned comment photo: ' . $uploadedFilePath);
    }
    error_log('SAFEZONE comment creation failed: ' . $exception->getMessage());
    safezoneSetFlash('error', 'Komentar belum dapat dikirim. Silakan coba lagi.');
    header('Location: ' . $reportUrl);
    exit;
}

safezoneSetFlash('success', 'Komentar dikirim dan akan tampil setelah ditinjau admin.');
header('Location: ' . $reportUrl);
exit;
