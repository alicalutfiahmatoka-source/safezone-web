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
$statusLabels = [
    'pending_verification' => 'Menunggu verifikasi',
    'verified' => 'Terverifikasi',
    'forwarded' => 'Diteruskan',
    'in_progress' => 'Sedang ditangani',
    'completed' => 'Selesai',
    'rejected' => 'Ditolak',
];
$allowedTransitions = [
    'pending_verification' => ['verified', 'rejected'],
    'verified' => ['forwarded', 'completed'],
    'forwarded' => ['in_progress', 'completed'],
    'in_progress' => ['completed'],
];
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'all';
if ($statusFilter !== 'all' && !array_key_exists($statusFilter, $statusLabels)) {
    $statusFilter = 'all';
}
$reportIdInput = $_GET['report_id'] ?? '';
$reportIdFocus = is_scalar($reportIdInput)
    ? filter_var((string) $reportIdInput, FILTER_VALIDATE_INT)
    : false;
if ($reportIdFocus === false || $reportIdFocus < 1) {
    $reportIdFocus = null;
}
$flash = safezoneTakeFlash();

$statsStatement = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending_verification'), 0) AS pending,
        COALESCE(SUM(status = 'verified'), 0) AS verified,
        COALESCE(SUM(status = 'forwarded'), 0) AS forwarded,
        COALESCE(SUM(status = 'in_progress'), 0) AS in_progress,
        COALESCE(SUM(status = 'completed'), 0) AS completed,
        COALESCE(SUM(status = 'rejected'), 0) AS rejected
     FROM reports"
);
$stats = $statsStatement->fetch();

$whereConditions = [];
$reportParameters = [];
if ($statusFilter !== 'all') {
    $whereConditions[] = 'reports.status = :status';
    $reportParameters['status'] = $statusFilter;
}
if ($reportIdFocus !== null) {
    $whereConditions[] = 'reports.id = :report_id';
    $reportParameters['report_id'] = $reportIdFocus;
}
$whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
$reportsStatement = $pdo->prepare(
    "SELECT reports.id, reports.title, reports.description, reports.photo_path,
            reports.latitude, reports.longitude, reports.location_label, reports.administrative_label, reports.status,
            reports.created_at, categories.name AS category_name,
            users.name AS reporter_name, users.email AS reporter_email
     FROM reports
     INNER JOIN categories ON categories.id = reports.category_id
     INNER JOIN users ON users.id = reports.user_id
     {$whereClause}
     ORDER BY reports.created_at DESC
     LIMIT 50"
);
$reportsStatement->execute($reportParameters);
$reports = $reportsStatement->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin SAFEZONE — Verifikasi Laporan</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261203-3">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203-3">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261203-3">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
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
                <a href="../index.php">Lihat situs</a>
                <a href="komentar.php">Moderasi komentar</a>
                <a href="kategori.php">Kelola kategori</a>
                <a href="pengguna.php">Kelola pengguna</a>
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
                <span class="section-kicker">PENGELOLAAN LAPORAN</span>
                <h1>Verifikasi laporan</h1>
                <p>Tinjau informasi sebelum laporan dipublikasikan di SAFEZONE.</p>
            </div>
            <span class="admin-indicator"><i></i> Area admin</span>
        </div>

        <section class="admin-stats" aria-label="Ringkasan laporan">
            <article><span>Total laporan</span><strong><?= number_format((int) $stats['total']) ?></strong></article>
            <article><span>Menunggu verifikasi</span><strong><?= number_format((int) $stats['pending']) ?></strong></article>
            <article><span>Terverifikasi</span><strong><?= number_format((int) $stats['verified']) ?></strong></article>
            <article><span>Diteruskan</span><strong><?= number_format((int) $stats['forwarded']) ?></strong></article>
            <article><span>Sedang ditangani</span><strong><?= number_format((int) $stats['in_progress']) ?></strong></article>
            <article><span>Selesai</span><strong><?= number_format((int) $stats['completed']) ?></strong></article>
            <article><span>Ditolak</span><strong><?= number_format((int) $stats['rejected']) ?></strong></article>
        </section>

        <section class="admin-report-section" aria-labelledby="report-list-title">
            <div class="admin-list-heading">
                <div>
                    <span class="section-kicker">TINJAUAN ADMIN</span>
                    <h2 id="report-list-title">Daftar laporan</h2>
                </div>
                <form class="status-filter" method="get">
                    <label for="status-filter">Filter status</label>
                    <select id="status-filter" name="status" onchange="this.form.submit()">
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua status</option>
                        <?php foreach ($statusLabels as $statusValue => $label): ?>
                            <option value="<?= $escape($statusValue) ?>" <?= $statusFilter === $statusValue ? 'selected' : '' ?>><?= $escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if ($reports): ?>
                <div class="admin-report-list">
                    <?php foreach ($reports as $report): ?>
                        <?php
                        $currentStatus = $report['status'];
                        $latitude = (string) $report['latitude'];
                        $longitude = (string) $report['longitude'];
                        $hasCoordinates = is_numeric($latitude) && is_numeric($longitude)
                            && (float) $latitude >= -90 && (float) $latitude <= 90
                            && (float) $longitude >= -180 && (float) $longitude <= 180;
                        $googleMapsUrl = $hasCoordinates
                            ? 'https://www.google.com/maps/search/?api=1&query='
                                . rawurlencode($latitude . ',' . $longitude)
                            : '';
                        $nextStatuses = $allowedTransitions[$currentStatus] ?? [];
                        $noteGuidance = [
                            'pending_verification' => 'Jelaskan hasil pemeriksaan; jika ditolak, tulis alasan penolakan.',
                            'verified' => 'Untuk selesai langsung, catat konfirmasi terbaru; untuk diteruskan, catat pihak dan bukti pengiriman.',
                            'forwarded' => 'Untuk penanganan, catat sumber konfirmasi; untuk selesai, catat bukti kondisi terbaru.',
                            'in_progress' => 'Catat bukti atau konfirmasi terbaru bahwa masalah telah ditangani.',
                        ][$currentStatus] ?? 'Jelaskan dasar perubahan status laporan.';
                        ?>
                        <article class="admin-report-card" id="report-<?= (int) $report['id'] ?>">
                            <div class="admin-report-head">
                                <span class="admin-category"><?= $escape($report['category_name']) ?></span>
                                <span class="admin-status status-<?= $escape($currentStatus) ?>"><?= $escape($statusLabels[$currentStatus] ?? 'Status diperbarui') ?></span>
                            </div>
                            <h3><?= $escape($report['title']) ?></h3>
                            <p class="admin-description"><?= nl2br($escape($report['description'])) ?></p>
                            <div class="admin-report-meta">
                                <span>Pelapor: <?= $escape($report['reporter_name']) ?> (<?= $escape($report['reporter_email']) ?>)</span>
                                <time datetime="<?= $escape($report['created_at']) ?>"><?= $escape(date('d M Y H:i', strtotime($report['created_at']))) ?></time>
                            </div>
                            <div class="admin-location">
                                <span><?= $escape($report['administrative_label'] ?: $report['location_label'] ?: 'Lokasi pada peta') ?></span>
                                <?php if ($report['location_label']): ?>
                                    <span>Patokan: <?= $escape($report['location_label']) ?></span>
                                <?php endif; ?>
                                <span class="coordinate-values">Lat: <?= $escape($latitude) ?> · Lon: <?= $escape($longitude) ?></span>
                                <?php if ($report['photo_path']): ?>
                                    <a href="foto.php?id=<?= (int) $report['id'] ?>" target="_blank" rel="noopener noreferrer">Lihat foto bukti ↗</a>
                                <?php endif; ?>
                            </div>
                            <a class="admin-detail-link" href="../pages/detail-laporan.php?id=<?= (int) $report['id'] ?>">Buka detail &amp; riwayat status <span aria-hidden="true">↗</span></a>
                            <details class="admin-map-details">
                                <summary>Lihat peta pada halaman ini</summary>
                                <div
                                    class="admin-report-map"
                                    data-latitude="<?= $escape($latitude) ?>"
                                    data-longitude="<?= $escape($longitude) ?>"
                                    data-status="<?= $escape($currentStatus) ?>"
                                    role="application"
                                    aria-label="Peta lokasi laporan <?= (int) $report['id'] ?>"
                                ></div>
                                <p class="admin-map-fallback" hidden>Peta dasar tidak tersedia. Gunakan koordinat latitude/longitude yang tercantum di atas.</p>
                                <p class="admin-map-attribution">Peta gelap © Esri · batas wilayah dan nama tempat Esri<?php if ($hasCoordinates): ?> · <a href="<?= $escape($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka titik di Google Maps ↗</a><?php endif; ?></p>
                            </details>

                            <?php if ($nextStatuses): ?>
                                <form class="admin-update-form" action="../actions/update_report_status.php" method="post">
                                    <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                                    <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                                    <div class="admin-field">
                                        <label for="new-status-<?= (int) $report['id'] ?>">Pembaruan status</label>
                                        <select id="new-status-<?= (int) $report['id'] ?>" name="new_status" required>
                                            <option value="">Pilih tindakan berikutnya</option>
                                            <?php foreach ($nextStatuses as $nextStatus): ?>
                                                <option value="<?= $escape($nextStatus) ?>"><?= $escape($statusLabels[$nextStatus]) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="admin-field admin-note-field">
                                        <label for="status-note-<?= (int) $report['id'] ?>">Catatan tinjauan / konfirmasi</label>
                                        <textarea id="status-note-<?= (int) $report['id'] ?>" name="note" rows="2" minlength="10" maxlength="1000" placeholder="<?= $escape($noteGuidance) ?> (minimal 10 karakter)." required></textarea>
                                    </div>
                                    <button class="button button-primary admin-update-button" type="submit">Simpan pembaruan <span aria-hidden="true">↗</span></button>
                                </form>
                            <?php else: ?>
                                <p class="admin-terminal-note">Status ini tidak memiliki tindakan lanjutan pada alur saat ini.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-empty">
                    <span class="empty-mark" aria-hidden="true">✓</span>
                    <h3>Tidak ada laporan pada filter ini</h3>
                    <p>Laporan yang masuk akan muncul di sini untuk ditinjau admin SAFEZONE.</p>
                </div>
            <?php endif; ?>
        </section>
        <p class="admin-disclaimer">Komentar dan foto warga adalah bahan tinjauan, bukan perubahan status otomatis. “Diteruskan” harus benar-benar dikirim ke pihak terkait; “Sedang ditangani” memerlukan konfirmasi penanganan; “Selesai” dapat dipilih setelah kondisi terbaru dipastikan, termasuk langsung dari “Terverifikasi”, dengan dasar konfirmasi dicatat. SAFEZONE tidak menganggap laporan diterima atau ditangani pihak lain tanpa bukti tersebut.</p>
    </main>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../assets/js/admin-map.js?v=20261124-21"></script>
</body>
</html>
