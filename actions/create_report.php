<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? 'user') !== 'user') {
    safezoneSetFlash('error', 'Silakan masuk dengan akun warga untuk membuat laporan.');
    header('Location: ../pages/masuk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!safezoneValidCsrfToken($_POST['csrf_token'] ?? null)) {
    safezoneSetFlash('error', 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
    header('Location: ../pages/buat-laporan.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
$locationLabel = isset($_POST['location_label']) && is_string($_POST['location_label'])
    ? trim($_POST['location_label'])
    : '';
$categoryInput = isset($_POST['category_id']) && is_scalar($_POST['category_id'])
    ? (string) $_POST['category_id']
    : '';
$categoryId = is_scalar($categoryInput)
    ? filter_var((string) $categoryInput, FILTER_VALIDATE_INT)
    : false;
$latitudeInput = isset($_POST['latitude']) && is_string($_POST['latitude']) ? $_POST['latitude'] : '';
$longitudeInput = isset($_POST['longitude']) && is_string($_POST['longitude']) ? $_POST['longitude'] : '';

$_SESSION['report_old_input'] = [
    'title' => $title,
    'category_id' => $categoryInput,
    'description' => $description,
    'location_label' => $locationLabel,
    'latitude' => $latitudeInput,
    'longitude' => $longitudeInput,
    'province' => isset($_POST['province']) && is_string($_POST['province']) ? trim($_POST['province']) : '',
    'regency' => isset($_POST['regency']) && is_string($_POST['regency']) ? trim($_POST['regency']) : '',
    'district' => isset($_POST['district']) && is_string($_POST['district']) ? trim($_POST['district']) : '',
    'village' => isset($_POST['village']) && is_string($_POST['village']) ? trim($_POST['village']) : '',
    'administrative_label' => isset($_POST['administrative_label']) && is_string($_POST['administrative_label']) ? trim($_POST['administrative_label']) : '',
];

$fail = static function (string $message): void {
    safezoneSetFlash('error', $message);
    header('Location: ../pages/buat-laporan.php');
    exit;
};

if (
    $title === ''
    || mb_strlen($title, 'UTF-8') > 150
    || mb_strlen($description, 'UTF-8') < 20
    || mb_strlen($description, 'UTF-8') > 5000
    || mb_strlen($locationLabel, 'UTF-8') > 255
) {
    $fail('Periksa kembali judul, deskripsi, dan nama lokasi. Deskripsi harus 20–5.000 karakter.');
}

if ($categoryId === false || $categoryId < 1) {
    $fail('Pilih kategori masalah yang tersedia.');
}

$categoryCheck = $pdo->prepare(
    'SELECT id FROM categories WHERE id = :id AND is_active = 1 LIMIT 1'
);
$categoryCheck->execute(['id' => $categoryId]);

if (!$categoryCheck->fetch()) {
    $fail('Kategori yang dipilih tidak tersedia. Silakan pilih kategori lain.');
}

if (
    $latitudeInput === ''
    || $longitudeInput === ''
    || !is_numeric($latitudeInput)
    || !is_numeric($longitudeInput)
) {
    $fail('Pilih titik lokasi pada peta atau gunakan GPS sebelum mengirim laporan.');
}

$latitude = (float) $latitudeInput;
$longitude = (float) $longitudeInput;

if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    $fail('Koordinat lokasi tidak valid. Pilih ulang titik pada peta.');
}

$reverseGeocode = static function (float $latitude, float $longitude): ?array {
    $url = 'https://nominatim.openstreetmap.org/reverse'
        . '?format=jsonv2&accept-language=id&zoom=18&addressdetails=1'
        . '&lat=' . rawurlencode((string) $latitude)
        . '&lon=' . rawurlencode((string) $longitude);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: SAFEZONE-Local-Prototype/1.0',
        ],
    ]);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || !is_array($decoded['address'] ?? null)) {
        return null;
    }

    $address = $decoded['address'];
    $province = trim((string) ($address['state'] ?? $address['province'] ?? ''));
    if ($province === '' && ($address['country_code'] ?? '') === 'id') {
        $province = trim((string) ($address['region'] ?? $address['city'] ?? ''));
    }
    $regency = trim((string) ($address['county'] ?? $address['city'] ?? $address['municipality'] ?? ''));
    $district = trim((string) ($address['state_district'] ?? $address['district'] ?? $address['city_district'] ?? $address['subdistrict'] ?? $address['residential'] ?? ''));
    $village = trim((string) ($address['village'] ?? $address['suburb'] ?? $address['neighbourhood'] ?? $address['quarter'] ?? ''));
    $parts = array_values(array_unique(array_filter([$district, $village, $regency, $province], static fn ($value) => $value !== '')));

    if ($parts === []) {
        return null;
    }

    return [
        'province' => $province,
        'regency' => $regency,
        'district' => $district,
        'village' => $village,
        'administrative_label' => implode(', ', $parts),
    ];
};

$administrativeLocation = $reverseGeocode($latitude, $longitude);
if ($administrativeLocation === null) {
    $fail('Nama wilayah dari titik peta belum dapat ditentukan. Pilih titik lagi atau cek koneksi internet, lalu coba kirim kembali.');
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

        $uploadDirectory = __DIR__ . '/../uploads/reports';
        if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            error_log('SAFEZONE could not create the report upload directory.');
            $fail('Foto belum dapat disimpan karena folder upload tidak tersedia.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
        $uploadedFilePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

        if (!@move_uploaded_file($photo['tmp_name'], $uploadedFilePath)) {
            error_log('SAFEZONE could not store an uploaded report photo.');
            $uploadedFilePath = null;
            $fail('Foto tidak dapat disimpan. Silakan coba lagi.');
        }

        $photoPath = 'uploads/reports/' . $fileName;
    }
}

$userId = (int) $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    $insertReport = $pdo->prepare(
        "INSERT INTO reports
            (user_id, category_id, title, description, photo_path, latitude, longitude,
             location_label, province, regency, district, village, administrative_label, status)
         VALUES
            (:user_id, :category_id, :title, :description, :photo_path, :latitude, :longitude,
             :location_label, :province, :regency, :district, :village, :administrative_label, 'pending_verification')"
    );
    $insertReport->execute([
        'user_id' => $userId,
        'category_id' => $categoryId,
        'title' => $title,
        'description' => $description,
        'photo_path' => $photoPath,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'location_label' => $locationLabel !== '' ? $locationLabel : null,
        'province' => $administrativeLocation['province'] !== '' ? $administrativeLocation['province'] : null,
        'regency' => $administrativeLocation['regency'] !== '' ? $administrativeLocation['regency'] : null,
        'district' => $administrativeLocation['district'] !== '' ? $administrativeLocation['district'] : null,
        'village' => $administrativeLocation['village'] !== '' ? $administrativeLocation['village'] : null,
        'administrative_label' => $administrativeLocation['administrative_label'],
    ]);

    $reportId = (int) $pdo->lastInsertId();
    $insertHistory = $pdo->prepare(
        'INSERT INTO report_status_history
            (report_id, changed_by, old_status, new_status, note)
         VALUES
            (:report_id, :changed_by, NULL, :new_status, :note)'
    );
    $insertHistory->execute([
        'report_id' => $reportId,
        'changed_by' => $userId,
        'new_status' => 'pending_verification',
        'note' => 'Laporan dibuat dan menunggu verifikasi SAFEZONE.',
    ]);

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($uploadedFilePath !== null && is_file($uploadedFilePath) && !unlink($uploadedFilePath)) {
        error_log('SAFEZONE could not remove an orphaned report photo: ' . $uploadedFilePath);
    }

    error_log('SAFEZONE report creation failed: ' . $exception->getMessage());
    $fail('Laporan belum dapat disimpan. Silakan coba lagi.');
}

unset($_SESSION['report_old_input']);
safezoneSetFlash('success', 'Laporan berhasil dikirim dan berstatus Menunggu Verifikasi.');
header('Location: ../pages/dashboard.php');
exit;
