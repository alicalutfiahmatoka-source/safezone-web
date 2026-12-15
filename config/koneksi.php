<?php

$host = 'localhost';
$database = 'safezone_db';
$username = 'root';
$password = '';

$dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('SAFEZONE database connection failed: ' . $exception->getMessage());
    throw new RuntimeException(
        'Koneksi database SAFEZONE gagal. Periksa layanan MySQL dan pengaturan di config/koneksi.php.',
        0,
        $exception
    );
}