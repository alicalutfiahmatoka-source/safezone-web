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
    header('Location: ../admin/pengguna.php');
    exit;
}

$userIdInput = $_POST['user_id'] ?? '';
$userId = is_scalar($userIdInput)
    ? filter_var((string) $userIdInput, FILTER_VALIDATE_INT)
    : false;
$role = isset($_POST['role']) && is_string($_POST['role']) ? $_POST['role'] : '';

if ($userId === false || $userId < 1 || !in_array($role, ['user', 'admin'], true)) {
    safezoneSetFlash('error', 'Pengguna atau role yang dipilih tidak valid.');
    header('Location: ../admin/pengguna.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

try {
    $pdo->beginTransaction();

    $findUser = $pdo->prepare('SELECT id, role FROM users WHERE id = :id FOR UPDATE');
    $findUser->execute(['id' => $userId]);
    $targetUser = $findUser->fetch();

    if (!$targetUser) {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Pengguna tidak ditemukan.');
        header('Location: ../admin/pengguna.php');
        exit;
    }

    if ((int) $targetUser['id'] === (int) $_SESSION['user_id'] && $role !== 'admin') {
        $pdo->rollBack();
        safezoneSetFlash('error', 'Anda tidak dapat menurunkan role akun yang sedang digunakan.');
        header('Location: ../admin/pengguna.php');
        exit;
    }

    if ($targetUser['role'] === 'admin' && $role === 'user') {
        $adminCountStatement = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
        $adminCount = (int) $adminCountStatement->fetch()['total'];
        if ($adminCount <= 1) {
            $pdo->rollBack();
            safezoneSetFlash('error', 'Minimal satu akun admin harus tetap tersedia.');
            header('Location: ../admin/pengguna.php');
            exit;
        }
    }

    $updateRole = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
    $updateRole->execute(['role' => $role, 'id' => $userId]);

    $pdo->commit();
    safezoneSetFlash('success', 'Role pengguna berhasil diperbarui.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('SAFEZONE user role update failed: ' . $exception->getMessage());
    safezoneSetFlash('error', 'Role pengguna belum dapat diperbarui. Silakan coba lagi.');
}

header('Location: ../admin/pengguna.php');
exit;
