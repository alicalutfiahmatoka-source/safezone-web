<?php

require __DIR__ . '/../includes/session.php';

$reportIdInput = $_GET['id'] ?? '';
$reportId = is_scalar($reportIdInput)
    ? filter_var((string) $reportIdInput, FILTER_VALIDATE_INT)
    : false;

if ($reportId === false || $reportId < 1) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

require __DIR__ . '/../config/koneksi.php';

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$isAuthenticated = isset($_SESSION['user_id']);
$role = $isAuthenticated ? (string) ($_SESSION['user_role'] ?? 'user') : 'guest';
$userId = $isAuthenticated ? (int) $_SESSION['user_id'] : 0;

$reportStatement = $pdo->prepare(
    'SELECT reports.id, reports.user_id, reports.title, reports.description,
            reports.photo_path, reports.latitude, reports.longitude,
            reports.location_label, reports.administrative_label,
            reports.status, reports.rejection_reason, reports.created_at,
            categories.name AS category_name,
            users.name AS reporter_name, users.email AS reporter_email
     FROM reports
     INNER JOIN categories ON categories.id = reports.category_id
     INNER JOIN users ON users.id = reports.user_id
     WHERE reports.id = :id
     LIMIT 1'
);
$reportStatement->execute(['id' => $reportId]);
$report = $reportStatement->fetch();

if (!$report) {
    http_response_code(404);
    exit('Laporan tidak ditemukan.');
}

$publicStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];
$isPublicReport = in_array($report['status'], $publicStatuses, true);
$isAdmin = $role === 'admin';
$isOwner = $isAuthenticated && (int) $report['user_id'] === $userId;

if (!$isPublicReport && !$isAdmin && !$isOwner) {
    if (!$isAuthenticated) {
        safezoneSetFlash('error', 'Masuk terlebih dahulu untuk melihat laporan yang belum dipublikasikan.');
        header('Location: masuk.php');
        exit;
    }

    http_response_code(403);
    exit('Anda tidak dapat melihat laporan yang belum dipublikasikan ini.');
}

$historyStatement = $pdo->prepare(
    'SELECT report_status_history.id, report_status_history.old_status,
            report_status_history.new_status, report_status_history.note,
            report_status_history.created_at,
            users.name AS changer_name
     FROM report_status_history
     LEFT JOIN users ON users.id = report_status_history.changed_by
     WHERE report_status_history.report_id = :report_id
     ORDER BY report_status_history.created_at ASC, report_status_history.id ASC'
);
$historyStatement->execute(['report_id' => $reportId]);
$history = $historyStatement->fetchAll();

$comments = [];
if ($isPublicReport) {
    $commentsStatement = $pdo->prepare(
        'SELECT report_comments.id, report_comments.body, report_comments.photo_path,
                report_comments.created_at,
                users.name AS commenter_name
         FROM report_comments
         INNER JOIN users ON users.id = report_comments.user_id
         WHERE report_comments.report_id = :report_id
           AND report_comments.status = :status
         ORDER BY report_comments.created_at DESC, report_comments.id DESC
         LIMIT 100'
    );
    $commentsStatement->execute([
        'report_id' => $reportId,
        'status' => 'approved',
    ]);
    $comments = $commentsStatement->fetchAll();
}

$flash = safezoneTakeFlash();

$statusLabels = [
    'pending_verification' => 'Menunggu verifikasi',
    'verified' => 'Terverifikasi',
    'forwarded' => 'Diteruskan',
    'in_progress' => 'Sedang ditangani',
    'completed' => 'Selesai',
    'rejected' => 'Ditolak',
];
$hasCoordinates = is_numeric($report['latitude']) && is_numeric($report['longitude'])
    && (float) $report['latitude'] >= -90 && (float) $report['latitude'] <= 90
    && (float) $report['longitude'] >= -180 && (float) $report['longitude'] <= 180;
$googleMapsUrl = $hasCoordinates
    ? 'https://www.google.com/maps/search/?api=1&query='
        . rawurlencode((string) $report['latitude'] . ',' . (string) $report['longitude'])
    : '';
$backLink = $isAdmin ? '../admin/index.php' : ($isOwner ? 'dashboard.php' : '../index.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($report['title']) ?> — SAFEZONE</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261203-3">
    <link rel="stylesheet" href="../assets/css/report-detail.css?v=20261203-3">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261203-3">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body class="report-detail-page">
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
            <nav class="dashboard-nav" aria-label="Navigasi laporan">
                <a href="<?= $escape($backLink) ?>">← Kembali</a>
            </nav>
        </div>
    </header>

    <main class="container report-detail-main">
        <div class="report-detail-heading">
            <div>
                <span class="section-kicker">DETAIL LAPORAN</span>
                <h1><?= $escape($report['title']) ?></h1>
            </div>
            <span class="report-detail-status status-<?= $escape($report['status']) ?>">
                <?= $escape($statusLabels[$report['status']] ?? 'Status diperbarui') ?>
            </span>
        </div>

        <div class="report-detail-grid">
            <article class="report-detail-card">
                <span class="detail-category"><?= $escape($report['category_name']) ?></span>
                <p class="detail-description"><?= nl2br($escape($report['description'])) ?></p>

                <dl class="detail-meta-list">
                    <?php if ($isAdmin): ?>
                        <div><dt>Pelapor</dt><dd><?= $escape($report['reporter_name']) ?> (<?= $escape($report['reporter_email']) ?>)</dd></div>
                    <?php elseif ($isOwner): ?>
                        <div><dt>Pelapor</dt><dd>Anda</dd></div>
                    <?php endif; ?>
                    <div><dt>Tanggal dibuat</dt><dd><time datetime="<?= $escape($report['created_at']) ?>"><?= $escape(date('d M Y H:i', strtotime($report['created_at']))) ?></time></dd></div>
                    <div><dt>Wilayah</dt><dd><?= $escape($report['administrative_label'] ?: $report['location_label'] ?: 'Lokasi pada peta') ?></dd></div>
                    <div><dt>Koordinat</dt><dd><?= $escape((string) $report['latitude']) ?>, <?= $escape((string) $report['longitude']) ?></dd></div>
                </dl>

                <?php if ($report['photo_path'] && ($isPublicReport || $isAdmin || $isOwner)): ?>
                    <figure class="detail-evidence">
                        <img src="foto-laporan.php?id=<?= (int) $report['id'] ?>" alt="Foto bukti laporan: <?= $escape($report['title']) ?>" loading="lazy">
                        <figcaption>Foto bukti laporan</figcaption>
                    </figure>
                <?php endif; ?>

                <?php if (!$isPublicReport && $report['rejection_reason']): ?>
                    <div class="detail-rejection">
                        <strong>Alasan penolakan</strong>
                        <p><?= nl2br($escape($report['rejection_reason'])) ?></p>
                    </div>
                <?php endif; ?>

                <div
                    id="report-detail-map"
                    class="report-detail-map"
                    data-latitude="<?= $escape((string) $report['latitude']) ?>"
                    data-longitude="<?= $escape((string) $report['longitude']) ?>"
                    data-status="<?= $escape($report['status']) ?>"
                    role="application"
                    aria-label="Peta detail laporan"
                ></div>
                <p class="detail-map-caption">
                    Peta gelap © Esri · batas wilayah dan nama tempat Esri
                    <?php if ($hasCoordinates): ?>
                        · <a class="detail-google-maps-link" href="<?= $escape($googleMapsUrl) ?>" target="_blank" rel="noopener noreferrer">Buka titik di Google Maps ↗</a>
                    <?php endif; ?>
                </p>
            </article>

            <aside class="report-history-card" aria-labelledby="history-title">
                <span class="section-kicker">RIWAYAT STATUS</span>
                <h2 id="history-title">Perubahan laporan</h2>

                <?php if ($history): ?>
                    <ol class="status-timeline">
                        <?php foreach ($history as $item): ?>
                            <li>
                                <span class="timeline-dot" aria-hidden="true"></span>
                                <div class="timeline-content">
                                    <strong><?= $escape($statusLabels[$item['new_status']] ?? 'Status diperbarui') ?></strong>
                                    <?php if ($item['old_status']): ?>
                                        <span>Dari <?= $escape($statusLabels[$item['old_status']] ?? $item['old_status']) ?></span>
                                    <?php endif; ?>
                                    <?php if ((!$isPublicReport || $isOwner || $isAdmin) && $item['note']): ?>
                                        <p><?= nl2br($escape($item['note'])) ?></p>
                                    <?php endif; ?>
                                    <time datetime="<?= $escape($item['created_at']) ?>">
                                        <?= $escape(date('d M Y H:i', strtotime($item['created_at']))) ?>
                                        <?php if ((!$isPublicReport || $isOwner || $isAdmin) && $item['changer_name']): ?>
                                            · <?= $escape($item['changer_name']) ?>
                                        <?php endif; ?>
                                    </time>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="timeline-empty">Belum ada riwayat status untuk laporan ini.</p>
                <?php endif; ?>
            </aside>
        </div>

        <?php if ($isPublicReport): ?>
            <section class="report-comments" id="komentar" aria-labelledby="comments-title">
                <div class="comments-heading">
                    <div>
                        <span class="section-kicker">RUANG KOMUNITAS</span>
                        <h2 id="comments-title">Komentar &amp; pembaruan warga</h2>
                    </div>
                    <span class="comments-count"><?= number_format(count($comments)) ?> ditampilkan</span>
                </div>
                <p class="comments-guidance">Bagikan informasi terbaru atau pengalaman di lokasi. Komentar ditinjau admin sebelum tampil; status resmi laporan hanya diperbarui admin.</p>

                <?php if ($flash): ?>
                    <div class="comments-flash alert-<?= $escape($flash['type'] ?? 'success') ?>" role="status">
                        <?= $escape($flash['message'] ?? '') ?>
                    </div>
                <?php endif; ?>

                <?php if ($comments): ?>
                    <div class="comment-list">
                        <?php foreach ($comments as $comment): ?>
                            <article class="comment-card">
                                <div class="comment-card-heading">
                                    <strong><?= $escape($comment['commenter_name']) ?></strong>
                                    <time datetime="<?= $escape($comment['created_at']) ?>"><?= $escape(date('d M Y H:i', strtotime($comment['created_at']))) ?></time>
                                </div>
                                <p><?= nl2br($escape($comment['body'])) ?></p>
                                <?php if ($comment['photo_path']): ?>
                                    <figure class="comment-evidence">
                                        <a href="foto-komentar.php?id=<?= (int) $comment['id'] ?>" target="_blank" rel="noopener noreferrer">
                                            <img src="foto-komentar.php?id=<?= (int) $comment['id'] ?>" alt="Foto pembaruan dari <?= $escape($comment['commenter_name']) ?>" loading="lazy">
                                        </a>
                                        <figcaption>Foto bukti dari warga</figcaption>
                                    </figure>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="comments-empty">Belum ada komentar yang ditampilkan. Jadilah yang pertama berbagi informasi.</p>
                <?php endif; ?>

                <?php if ($role === 'user'): ?>
                    <form class="comment-form" action="../actions/create_comment.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                        <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                        <label for="comment-body">Tulis komentar</label>
                        <textarea id="comment-body" name="body" rows="4" minlength="2" maxlength="2000" placeholder="Contoh: Kondisi di lokasi hari ini…" required></textarea>
                        <label for="comment-photo">Foto situasi (opsional)</label>
                        <input id="comment-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                        <span class="comment-photo-guidance">JPG, PNG, atau WebP · maksimal 5 MB. Foto ditinjau admin sebelum ditampilkan.</span>
                        <div class="comment-form-footer">
                            <span>Komentar dan foto akan tampil setelah ditinjau admin. Maksimal 2.000 karakter.</span>
                            <button class="button button-primary" type="submit">Kirim komentar</button>
                        </div>
                    </form>
                <?php elseif (!$isAuthenticated): ?>
                    <div class="comment-login-prompt">
                        <span>Masuk untuk ikut berbagi informasi dengan komunitas.</span>
                        <a class="button button-outline" href="masuk.php">Masuk untuk berkomentar</a>
                    </div>
                <?php else: ?>
                    <p class="comment-admin-note">Akun admin meninjau komentar melalui halaman moderasi.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../assets/js/report-detail-map.js?v=20261124-21"></script>
</body>
</html>
