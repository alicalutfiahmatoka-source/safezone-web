<?php

require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!safezoneValidCsrfToken($_POST['csrf_token'] ?? null)) {
    safezoneSetFlash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ../pages/daftar.php');
    exit;
}

$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
$passwordConfirmation = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation'])
    ? $_POST['password_confirmation']
    : '';
$provinceId = isset($_POST['province_id']) && is_string($_POST['province_id']) ? trim($_POST['province_id']) : '';
$provinceName = isset($_POST['province_name']) && is_string($_POST['province_name']) ? trim($_POST['province_name']) : '';
$regencyId = isset($_POST['regency_id']) && is_string($_POST['regency_id']) ? trim($_POST['regency_id']) : '';
$regencyName = isset($_POST['regency_name']) && is_string($_POST['regency_name']) ? trim($_POST['regency_name']) : '';
$districtId = isset($_POST['district_id']) && is_string($_POST['district_id']) ? trim($_POST['district_id']) : '';
$districtName = isset($_POST['district_name']) && is_string($_POST['district_name']) ? trim($_POST['district_name']) : '';
$villageId = isset($_POST['village_id']) && is_string($_POST['village_id']) ? trim($_POST['village_id']) : '';
$villageName = isset($_POST['village_name']) && is_string($_POST['village_name']) ? trim($_POST['village_name']) : '';

$_SESSION['auth_old_input'] = [
    'name' => $name,
    'email' => $email,
    'province_name' => $provinceName,
    'regency_name' => $regencyName,
    'district_name' => $districtName,
    'village_name' => $villageName,
];

if (
    $name === ''
    || mb_strlen($name, 'UTF-8') > 100
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    || strlen($email) > 191
    || strlen($password) < 8
    || $password !== $passwordConfirmation
    || $provinceId === ''
    || $provinceName === ''
    || $regencyId === ''
    || $regencyName === ''
    || $districtId === ''
    || $districtName === ''
    || $villageId === ''
    || $villageName === ''
) {
    safezoneSetFlash('error', 'Periksa kembali nama, email, kata sandi, dan seluruh pilihan wilayah.');
    header('Location: ../pages/daftar.php');
    exit;
}

$existingUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$existingUser->execute(['email' => $email]);

if ($existingUser->fetch()) {
    safezoneSetFlash('error', 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.');
    header('Location: ../pages/daftar.php');
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    throw new RuntimeException('Kata sandi tidak dapat diproses.');
}

try {
    $insertUser = $pdo->prepare(
        'INSERT INTO users
            (name, email, password_hash, province_id, province_name, regency_id, regency_name,
             district_id, district_name, village_id, village_name)
         VALUES
            (:name, :email, :password_hash, :province_id, :province_name, :regency_id, :regency_name,
             :district_id, :district_name, :village_id, :village_name)'
    );
    $insertUser->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
        'province_id' => $provinceId,
        'province_name' => $provinceName,
        'regency_id' => $regencyId,
        'regency_name' => $regencyName,
        'district_id' => $districtId,
        'district_name' => $districtName,
        'village_id' => $villageId,
        'village_name' => $villageName,
    ]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        safezoneSetFlash('error', 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.');
        header('Location: ../pages/daftar.php');
        exit;
    }

    error_log('SAFEZONE registration failed: ' . $exception->getMessage());
    throw $exception;
}

unset($_SESSION['auth_old_input']);
safezoneSetFlash('success', 'Akun berhasil dibuat. Silakan masuk dengan email dan kata sandi Anda.');
header('Location: ../pages/masuk.php');
exit;
