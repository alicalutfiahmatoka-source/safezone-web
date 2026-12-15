<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id'])) {
    safezoneSetFlash('error', 'Silakan masuk terlebih dahulu untuk melihat dashboard.');
    header('Location: masuk.php');
    exit;
}

if (($_SESSION['user_role'] ?? 'user') !== 'user') {
    header('Location: ../admin/index.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$userId = (int) $_SESSION['user_id'];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$countStatement = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending_verification'), 0) AS pending,
        COALESCE(SUM(status = 'in_progress'), 0) AS in_progress,
        COALESCE(SUM(status = 'completed'), 0) AS completed
     FROM reports
     WHERE user_id = :user_id"
);
$countStatement->execute(['user_id' => $userId]);
$reportCounts = $countStatement->fetch();

$accountStatement = $pdo->prepare(
    'SELECT province_name, regency_name, district_name, village_name
     FROM users
     WHERE id = :user_id
     LIMIT 1'
);
$accountStatement->execute(['user_id' => $userId]);
$accountLocation = $accountStatement->fetch();

$historyStatement = $pdo->prepare(
    'SELECT reports.id, reports.title, reports.status, reports.location_label, reports.administrative_label, reports.created_at,
            categories.name AS category_name
     FROM reports
     INNER JOIN categories ON categories.id = reports.category_id
     WHERE reports.user_id = :user_id
     ORDER BY reports.created_at DESC
     LIMIT 10'
);
$historyStatement->execute(['user_id' => $userId]);
$reports = $historyStatement->fetchAll();
$flash = safezoneTakeFlash();

$statusLabels = [
    'pending_verification' => 'Menunggu verifikasi',
    'verified' => 'Terverifikasi',
    'forwarded' => 'Diteruskan',
    'in_progress' => 'Sedang ditangani',
    'completed' => 'Selesai',
    'rejected' => 'Ditolak',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Saya — SAFEZONE</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261203-2">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=20261203-1">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261203-2">
</head>
<body class="dashboard-page">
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
            <nav class="dashboard-nav" aria-label="Navigasi akun">
                <a href="dashboard.php" class="sidebar-active">Dashboard</a>
                <a href="buat-laporan.php">Buat laporan</a>
                <a href="../index.php#peta-laporan">Peta laporan</a>
                <span class="sidebar-account">Halo, <?= $escape($_SESSION['user_name'] ?? 'Pengguna') ?></span>
                <form action="../actions/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                    <button class="nav-logout" type="submit">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="container dashboard-main">
        <?php if ($flash): ?>
            <div class="dashboard-flash alert-<?= $escape($flash['type'] ?? 'success') ?>" role="status">
                <?= $escape($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>
        <div class="dashboard-welcome">
            <div>
                <span class="section-kicker">DASHBOARD PENGGUNA</span>
                <h1>Halo, <?= $escape($_SESSION['user_name'] ?? 'Pengguna') ?>.</h1>
                <p>Pantau ringkasan dan perkembangan laporan yang Anda buat.</p>
            </div>
            <div class="dashboard-actions">
                <a class="button button-primary" href="buat-laporan.php">Buat laporan <span aria-hidden="true">↗</span></a>
                <a class="text-link" href="../index.php#peta-laporan">Jelajahi peta <span aria-hidden="true">↗</span></a>
            </div>
        </div>

        <?php
        $dashboardLocation = array_values(array_filter([
            $accountLocation['village_name'] ?? null,
            $accountLocation['district_name'] ?? null,
            $accountLocation['regency_name'] ?? null,
            $accountLocation['province_name'] ?? null,
        ], static fn ($value) => $value !== null && $value !== ''));
        ?>
        <div class="dashboard-location-card">
            <span class="dashboard-location-icon" aria-hidden="true">⌖</span>
            <div>
                <span>Wilayah akun</span>
                <strong><?= $escape($dashboardLocation ? implode(', ', $dashboardLocation) : 'Belum dipilih') ?></strong>
            </div>
        </div>

        <section class="dashboard-stats" aria-label="Ringkasan laporan saya">
            <article class="dashboard-stat">
                <span class="dashboard-stat-label">Total laporan</span>
                <strong><?= number_format((int) $reportCounts['total']) ?></strong>
                <span class="dashboard-stat-note">Laporan yang Anda kirim</span>
            </article>
            <article class="dashboard-stat">
                <span class="dashboard-stat-label">Menunggu verifikasi</span>
                <strong><?= number_format((int) $reportCounts['pending']) ?></strong>
                <span class="dashboard-stat-note">Menunggu tinjauan admin</span>
            </article>
            <article class="dashboard-stat">
                <span class="dashboard-stat-label">Sedang ditangani</span>
                <strong><?= number_format((int) $reportCounts['in_progress']) ?></strong>
                <span class="dashboard-stat-note">Sesuai status yang tercatat</span>
            </article>
            <article class="dashboard-stat">
                <span class="dashboard-stat-label">Selesai</span>
                <strong><?= number_format((int) $reportCounts['completed']) ?></strong>
                <span class="dashboard-stat-note">Ditandai selesai di SAFEZONE</span>
            </article>
        </section>

        <section class="dashboard-history" aria-labelledby="history-title">
            <div class="dashboard-section-heading">
                <div>
                    <span class="section-kicker">AKTIVITAS ANDA</span>
                    <h2 id="history-title">Riwayat laporan</h2>
                </div>
                <span class="history-limit">Menampilkan hingga 10 laporan terbaru</span>
            </div>

            <?php if ($reports): ?>
                <div class="history-list">
                    <?php foreach ($reports as $report): ?>
                        <?php $status = $report['status']; ?>
                        <article class="history-item">
                            <span class="history-marker" aria-hidden="true"></span>
                            <div class="history-content">
                                <div class="history-topline">
                                    <span class="history-category"><?= $escape($report['category_name']) ?></span>
                                    <span class="report-status status-<?= $escape($status) ?>"><?= $escape($statusLabels[$status] ?? 'Status diperbarui') ?></span>
                                </div>
                                <h3><?= $escape($report['title']) ?></h3>
                                <div class="history-meta">
                                    <span>⌖ <?= $escape($report['administrative_label'] ?: $report['location_label'] ?: 'Lokasi pada peta') ?></span>
                                    <time datetime="<?= $escape($report['created_at']) ?>"><?= $escape(date('d M Y', strtotime($report['created_at']))) ?></time>
                                </div>
                                <a class="history-detail-link" href="detail-laporan.php?id=<?= (int) $report['id'] ?>">Lihat detail &amp; riwayat <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">
                    <span class="empty-mark" aria-hidden="true">⌖</span>
                    <h3>Belum ada laporan dari Anda</h3>
                    <p>Setelah fitur pelaporan tersedia, laporan yang Anda kirim akan tercatat dan dapat dipantau di bagian ini.</p>
                    <a class="text-link" href="../index.php#cara-kerja">Lihat cara kerja SAFEZONE <span aria-hidden="true">↗</span></a>
                </div>
            <?php endif; ?>
        </section>

        <p class="dashboard-disclaimer">Status di atas mencerminkan informasi yang tercatat di SAFEZONE. “Diteruskan”, “Sedang ditangani”, dan “Selesai” hanya digunakan berdasarkan konfirmasi yang tersedia; status bukan jaminan penanganan oleh pihak lain.</p>
    </main>
</body>
</html>
