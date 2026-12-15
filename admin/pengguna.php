<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id'])) {
    safezoneSetFlash('error', 'Silakan masuk terlebih dahulu.');
    header('Location: ../pages/masuk.php');
    exit;
}

if (($_SESSION['user_role'] ?? 'user') !== 'admin') {
    safezoneSetFlash('error', 'Halaman ini hanya dapat diakses oleh admin SAFEZONE.');
    header('Location: ../pages/dashboard.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$flash = safezoneTakeFlash();

$userStatement = $pdo->query(
    'SELECT users.id, users.name, users.email, users.role, users.created_at,
            users.province_name, users.regency_name, users.district_name, users.village_name,
            COUNT(reports.id) AS report_count
     FROM users
     LEFT JOIN reports ON reports.user_id = users.id
     GROUP BY users.id, users.name, users.email, users.role, users.created_at,
              users.province_name, users.regency_name, users.district_name, users.village_name
     ORDER BY users.created_at DESC'
);
$users = $userStatement->fetchAll();

$provinceUserStatement = $pdo->query(
    'SELECT province_name, COUNT(*) AS total
     FROM users
     WHERE province_name IS NOT NULL AND province_name <> ""
     GROUP BY province_name
     ORDER BY total DESC, province_name ASC
     LIMIT 8'
);
$provinceUsers = $provinceUserStatement->fetchAll();

$provinceReportStatement = $pdo->query(
    'SELECT users.province_name, COUNT(reports.id) AS total
     FROM reports
     INNER JOIN users ON users.id = reports.user_id
     WHERE users.province_name IS NOT NULL AND users.province_name <> ""
     GROUP BY users.province_name
     ORDER BY total DESC, users.province_name ASC
     LIMIT 8'
);
$provinceReports = $provinceReportStatement->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pengguna — SAFEZONE Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261203-3">
</head>
<body class="admin-page">
    <header class="site-header">
        <div class="container nav-container">
            <a class="brand" href="../index.php" aria-label="SAFEZONE, kembali ke beranda">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M16 3.5 26 7v7.4c0 6.4-4.1 11.6-10 14.1C10.1 26 6 20.8 6 14.4V7l10-3.5Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                        <path d="m11.5 15.8 3 3 6.3-6.4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="brand-name">SAFEZONE<span>.</span></span>
            </a>
            <nav class="dashboard-nav" aria-label="Navigasi admin">
                <a href="index.php">Laporan</a>
                <a href="komentar.php">Moderasi komentar</a>
                <a href="kategori.php">Kelola kategori</a>
                <a href="../index.php">Lihat situs</a>
                <span>Admin: <?= $escape($_SESSION['user_name'] ?? 'Admin') ?></span>
                <form action="../actions/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                    <button class="nav-logout" type="submit">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="container admin-main">
        <?php if ($flash): ?>
            <div class="admin-flash alert-<?= $escape($flash['type'] ?? 'success') ?>" role="status">
                <?= $escape($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <div class="admin-heading">
            <div>
                <span class="section-kicker">PENGELOLAAN AKUN</span>
                <h1>Kelola pengguna</h1>
                <p>Periksa akun terdaftar dan ubah role yang memiliki hak akses.</p>
            </div>
            <span class="admin-indicator"><i></i> Area admin</span>
        </div>

        <section class="region-analytics" aria-label="Analitik asal pengguna dan laporan">
            <article class="region-chart-card">
                <div class="region-chart-heading">
                    <div><span class="section-kicker">DISTRIBUSI PENGGUNA</span><h2>Paling banyak dari provinsi</h2></div>
                    <span><?= count($provinceUsers) ?> provinsi</span>
                </div>
                <?php if ($provinceUsers): ?>
                    <div class="region-bar-list">
                        <?php
                        $maxUserProvince = max(array_map(static fn ($row) => (int) $row['total'], $provinceUsers));
                        foreach ($provinceUsers as $row):
                            $width = $maxUserProvince > 0 ? round(((int) $row['total'] / $maxUserProvince) * 100) : 0;
                        ?>
                            <div class="region-bar-row">
                                <div><strong><?= $escape($row['province_name']) ?></strong><span><?= (int) $row['total'] ?> pengguna</span></div>
                                <div class="region-bar-track"><span style="width:<?= $width ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="region-empty">Belum ada data provinsi pengguna.</p>
                <?php endif; ?>
            </article>

            <article class="region-chart-card">
                <div class="region-chart-heading">
                    <div><span class="section-kicker">DISTRIBUSI LAPORAN</span><h2>Paling banyak dilaporkan dari</h2></div>
                    <span><?= count($provinceReports) ?> provinsi</span>
                </div>
                <?php if ($provinceReports): ?>
                    <div class="region-bar-list">
                        <?php
                        $maxReportProvince = max(array_map(static fn ($row) => (int) $row['total'], $provinceReports));
                        foreach ($provinceReports as $row):
                            $width = $maxReportProvince > 0 ? round(((int) $row['total'] / $maxReportProvince) * 100) : 0;
                        ?>
                            <div class="region-bar-row">
                                <div><strong><?= $escape($row['province_name']) ?></strong><span><?= (int) $row['total'] ?> laporan</span></div>
                                <div class="region-bar-track report-bar"><span style="width:<?= $width ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="region-empty">Belum ada laporan yang terhubung dengan wilayah pengguna.</p>
                <?php endif; ?>
            </article>
        </section>

        <section class="admin-report-section" aria-label="Daftar pengguna">
            <div class="admin-list-heading">
                <div>
                    <span class="section-kicker">AKUN SAFEZONE</span>
                    <h2>Daftar pengguna</h2>
                </div>
                <span class="history-limit"><?= count($users) ?> akun terdaftar</span>
            </div>

            <div class="user-admin-list">
                <?php foreach ($users as $user): ?>
                    <article class="user-admin-card">
                        <div class="user-admin-main">
                            <strong><?= $escape($user['name']) ?></strong>
                            <span><?= $escape($user['email']) ?></span>
                            <?php
                            $accountLocation = array_values(array_filter([
                                $user['village_name'],
                                $user['district_name'],
                                $user['regency_name'],
                                $user['province_name'],
                            ], static fn ($value) => $value !== null && $value !== ''));
                            ?>
                            <span>⌖ <?= $escape($accountLocation ? implode(', ', $accountLocation) : 'Wilayah belum tersedia') ?></span>
                            <time datetime="<?= $escape($user['created_at']) ?>">Bergabung <?= $escape(date('d M Y', strtotime($user['created_at']))) ?></time>
                        </div>
                        <div class="user-admin-stat">
                            <strong><?= number_format((int) $user['report_count']) ?></strong>
                            <span>laporan</span>
                        </div>
                        <form class="user-role-form" action="../actions/manage_user.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                            <label for="role-<?= (int) $user['id'] ?>">Role</label>
                            <select id="role-<?= (int) $user['id'] ?>" name="role" <?= (int) $user['id'] === (int) $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Pengguna</option>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                                <button class="category-save-button" type="submit">Simpan role</button>
                            <?php endif; ?>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>
