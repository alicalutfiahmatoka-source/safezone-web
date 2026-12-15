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
    header('Location: ../admin/kategori.php');
    exit;
}

$operation = isset($_POST['operation']) && is_string($_POST['operation'])
    ? $_POST['operation']
    : '';
$categoryIdInput = $_POST['category_id'] ?? '';
$categoryId = is_scalar($categoryIdInput)
    ? filter_var((string) $categoryIdInput, FILTER_VALIDATE_INT)
    : false;
$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$slug = isset($_POST['slug']) && is_string($_POST['slug']) ? trim(mb_strtolower($_POST['slug'], 'UTF-8')) : '';

$makeSlug = static function (string $value): string {
    $value = mb_strtolower(trim($value), 'UTF-8');
    $value = str_replace(
        [' ', 'á', 'à', 'ä', 'â', 'é', 'è', 'ë', 'ê', 'í', 'ì', 'ï', 'î', 'ó', 'ò', 'ö', 'ô', 'ú', 'ù', 'ü', 'û', 'ñ', 'ç'],
        ['-', 'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c'],
        $value
    );
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim((string) $value, '-');
};

if ($operation === 'add' || $operation === 'update') {
    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
        safezoneSetFlash('error', 'Nama kategori harus 2–100 karakter.');
        header('Location: ../admin/kategori.php');
        exit;
    }

    if ($slug === '') {
        $slug = $makeSlug($name);
    } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        safezoneSetFlash('error', 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.');
        header('Location: ../admin/kategori.php');
        exit;
    }
}

require __DIR__ . '/../config/koneksi.php';

try {
    if ($operation === 'add') {
        $insert = $pdo->prepare(
            'INSERT INTO categories (name, slug, is_active) VALUES (:name, :slug, 1)'
        );
        $insert->execute(['name' => $name, 'slug' => $slug]);
        safezoneSetFlash('success', 'Kategori baru berhasil ditambahkan.');
    } elseif ($operation === 'update') {
        if ($categoryId === false || $categoryId < 1) {
            safezoneSetFlash('error', 'Kategori tidak valid.');
            header('Location: ../admin/kategori.php');
            exit;
        }

        $update = $pdo->prepare(
            'UPDATE categories SET name = :name, slug = :slug WHERE id = :id'
        );
        $update->execute(['name' => $name, 'slug' => $slug, 'id' => $categoryId]);
        safezoneSetFlash('success', 'Kategori berhasil diperbarui.');
    } elseif ($operation === 'toggle') {
        if ($categoryId === false || $categoryId < 1) {
            safezoneSetFlash('error', 'Kategori tidak valid.');
            header('Location: ../admin/kategori.php');
            exit;
        }

        $toggle = $pdo->prepare(
            'UPDATE categories
             SET is_active = IF(is_active = 1, 0, 1)
             WHERE id = :id'
        );
        $toggle->execute(['id' => $categoryId]);
        safezoneSetFlash('success', 'Status kategori berhasil diperbarui.');
    } else {
        safezoneSetFlash('error', 'Tindakan kategori tidak dikenal.');
    }
} catch (PDOException $exception) {
    if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
        safezoneSetFlash('error', 'Nama atau slug kategori sudah digunakan.');
    } else {
        error_log('SAFEZONE category management failed: ' . $exception->getMessage());
        safezoneSetFlash('error', 'Kategori belum dapat disimpan. Silakan coba lagi.');
    }
}

header('Location: ../admin/kategori.php');
exit;
