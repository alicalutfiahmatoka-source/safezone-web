<?php

require __DIR__ . '/../includes/session.php';
require __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

if (!safezoneValidCsrfToken($_POST['csrf_token'] ?? null)) {
    safezoneSetFlash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: ../pages/masuk.php');
    exit;
}

$email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
$_SESSION['auth_old_input'] = ['email' => $email];

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
    safezoneSetFlash('error', 'Email atau kata sandi tidak sesuai.');
    header('Location: ../pages/masuk.php');
    exit;
}

$findUser = $pdo->prepare(
    'SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1'
);
$findUser->execute(['email' => $email]);
$user = $findUser->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    safezoneSetFlash('error', 'Email atau kata sandi tidak sesuai.');
    header('Location: ../pages/masuk.php');
    exit;
}

if (!session_regenerate_id(true)) {
    throw new RuntimeException('Sesi masuk tidak dapat diperbarui.');
}

unset($_SESSION['auth_old_input']);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];

safezoneSetFlash('success', 'Berhasil masuk. Selamat datang, ' . $user['name'] . '.');
header('Location: ' . ($user['role'] === 'admin' ? '../admin/index.php' : '../pages/dashboard.php'));
exit;
