<?php

require __DIR__ . '/includes/session.php';
require __DIR__ . '/config/koneksi.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function categoryIcon(string $slug): string
{
    $icons = [
        'banjir' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M5 20.5c3.2 0 3.2-3 6.4-3s3.2 3 6.4 3 3.2-3 6.4-3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M5 25c3.2 0 3.2-3 6.4-3s3.2 3 6.4 3 3.2-3 6.4-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".72"/><path d="M16 7.2c-2.8 3.4-5.2 6.1-5.2 8.7a5.2 5.2 0 0 0 10.4 0c0-2.6-2.4-5.3-5.2-8.7Z" fill="currentColor" opacity=".16"/><path d="M16 10.2c-1.7 2.1-3 3.7-3 5.5a3 3 0 0 0 6 0c0-1.8-1.3-3.4-3-5.5Z" fill="currentColor"/></svg>',
        'drainase' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M7 8h18M7 13h18M7 18h18M7 23h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" opacity=".8"/><path d="M10 6v20M22 6v20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M13 16h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'jalan-rusak' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M11 5 8 27M21 5l3 22" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><path d="m16 8-1 5 3 3-3 4 2 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 6v4M16 15v4M16 23v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" opacity=".45"/></svg>',
        'lampu-jalan' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M12 27V10.5c0-3.2 2.4-5.5 5.5-5.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M16 5h7l-2 6h-5l-2-6h2Z" fill="currentColor" opacity=".18"/><path d="M17.5 5h5.8l-1.7 5.2h-5.8L17.5 5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M18 10.2 17 14M21 10.2l1 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'pohon-tumbang' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M8 25c4.5-8 9-11.8 16-15" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M19 12c-3.2-1-5.3-3.2-5.8-6.2 3.5-.2 6.3 1.3 7.8 4.2M15 16c-3.8-.5-6.4-2.6-7.6-5.8 4-.8 7.2.5 9.2 3.8M12 21c-3.3-.2-5.9-1.8-7.4-4.5 3.7-1.2 7-.2 9 2.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 25h13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'sampah' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M8 10h16l-1.3 16H9.3L8 10Z" fill="currentColor" opacity=".12"/><path d="M8 10h16M13 10V7h6v3M11 14l1 8M16 14v8M21 14l-1 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'fasilitas-umum-lainnya' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M7 26V10l9-4 9 4v16M12 26v-7h8v7M10 14h3M19 14h3M10 18h3M19 18h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M16 6v20" stroke="currentColor" stroke-width="1.5" opacity=".5"/></svg>',
    ];
    return $icons[$slug] ?? '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><circle cx="16" cy="16" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M16 11v10M11 16h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
}

$publicStatuses = ['verified', 'forwarded', 'in_progress', 'completed'];
$statusLabels = [
    'verified' => 'Terverifikasi',
    'forwarded' => 'Diteruskan',
    'in_progress' => 'Sedang ditangani',
    'completed' => 'Selesai',
];

$statsStatement = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status IN ('verified', 'forwarded', 'in_progress', 'completed')) AS public_total,
        SUM(status = 'completed') AS completed_total
     FROM reports"
);
$stats = $statsStatement->fetch();

$categoryStatement = $pdo->query(
    'SELECT name, slug FROM categories WHERE is_active = 1 ORDER BY name'
);
$categories = $categoryStatement->fetchAll();

$placeholders = implode(',', array_fill(0, count($publicStatuses), '?'));
$latestStatement = $pdo->prepare(
    "SELECT reports.id, reports.title, reports.description, reports.latitude,
            reports.longitude, reports.location_label, reports.administrative_label, reports.status,
            reports.created_at, categories.name AS category_name
     FROM reports
     INNER JOIN categories ON categories.id = reports.category_id
     WHERE reports.status IN ({$placeholders})
     ORDER BY reports.created_at DESC
     LIMIT 3"
);
$latestStatement->execute($publicStatuses);
$latestReports = $latestStatement->fetchAll();

$mapStatement = $pdo->prepare(
    "SELECT reports.id, reports.title, reports.latitude, reports.longitude,
            reports.location_label, reports.administrative_label, reports.status, categories.name AS category_name
     FROM reports
     INNER JOIN categories ON categories.id = reports.category_id
     WHERE reports.status IN ({$placeholders})
     ORDER BY reports.created_at DESC"
);
$mapStatement->execute($publicStatuses);
$mapReports = $mapStatement->fetchAll();

$statusLabelsForJs = $statusLabels;
$mapReportsJson = json_encode(
    $mapReports,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
$flash = safezoneTakeFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SAFEZONE membantu warga melihat dan memantau laporan masalah lingkungan serta fasilitas umum di sekitar mereka.">
    <title>SAFEZONE — Laporan Lingkungan untuk Sekitar yang Lebih Aman</title>
    <link rel="preconnect" href="https://unpkg.com">
    <link rel="preconnect" href="https://server.arcgisonline.com">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="assets/css/style.css?v=20261203-4">
    <link rel="stylesheet" href="assets/css/theme.css?v=20261203-3">
</head>
<body>
    <header class="site-header" id="top">
        <div class="container nav-container">
            <a class="brand" href="#top" aria-label="SAFEZONE, kembali ke beranda">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M16 3.5 26 7v7.4c0 6.4-4.1 11.6-10 14.1C10.1 26 6 20.8 6 14.4V7l10-3.5Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                        <path d="m11.5 15.8 3 3 6.3-6.4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="brand-name">SAFEZONE<span>.</span></span>
            </a>

            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Buka navigasi">
                <span></span><span></span>
            </button>

            <nav class="primary-nav" id="primary-nav" aria-label="Navigasi utama">
                <a href="#cara-kerja">Cara kerja</a>
                <a href="#kategori">Kategori</a>
                <a href="#peta-laporan">Peta laporan</a>
                <?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? 'user') === 'admin'): ?>
                    <a href="admin/index.php">Admin</a>
                    <a href="admin/kategori.php">Kategori</a>
                    <a href="admin/pengguna.php">Pengguna</a>
                    <span class="nav-greeting">Halo, <?= e((string) ($_SESSION['user_name'] ?? 'Admin')) ?></span>
                    <form class="logout-form" action="actions/logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(safezoneCsrfToken()) ?>">
                        <button class="nav-logout" type="submit">Keluar</button>
                    </form>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <a href="pages/buat-laporan.php">Buat laporan</a>
                    <a href="pages/dashboard.php">Dashboard saya</a>
                    <span class="nav-greeting">Halo, <?= e((string) ($_SESSION['user_name'] ?? 'Pengguna')) ?></span>
                    <form class="logout-form" action="actions/logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(safezoneCsrfToken()) ?>">
                        <button class="nav-logout" type="submit">Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="pages/masuk.php">Masuk</a>
                    <a class="button button-small button-dark nav-cta" href="pages/daftar.php">Buat akun <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="container home-flash alert-<?= e((string) ($flash['type'] ?? 'success')) ?>" role="status">
            <?= e((string) ($flash['message'] ?? '')) ?>
        </div>
    <?php endif; ?>

    <main>
        <section class="hero-section">
            <div class="container hero-grid">
                <div class="hero-copy">
                    <div class="eyebrow"><span class="eyebrow-dot"></span> Ruang bersama, perhatian bersama</div>
                    <h1>Lingkungan lebih baik dimulai dari <span>kepedulian.</span></h1>
                    <p class="hero-description">Temukan laporan masalah lingkungan dan fasilitas umum di sekitar. Pantau perkembangannya, dan bantu suara warga terlihat.</p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="#peta-laporan">Lihat laporan di peta <span aria-hidden="true">↗</span></a>
                        <a class="text-link" href="#cara-kerja">Kenali SAFEZONE <span aria-hidden="true">↓</span></a>
                    </div>
                    <div class="hero-note">
                        <span class="note-icon" aria-hidden="true">i</span>
                        <p>SAFEZONE adalah platform pelaporan independen. Status laporan menunjukkan pembaruan yang tercatat di platform ini.</p>
                    </div>
                </div>

                <div class="hero-visual" aria-label="Ilustrasi peta laporan SAFEZONE">
                    <div class="visual-orbit orbit-one"></div>
                    <div class="visual-orbit orbit-two"></div>
                    <div class="visual-map-card">
                        <div class="map-card-top">
                            <span class="map-live"><span></span> PANTAU AREA</span>
                            <span class="map-card-menu" aria-hidden="true">•••</span>
                        </div>
                        <div class="mini-map">
                            <div class="map-grid-line map-grid-line-one"></div>
                            <div class="map-grid-line map-grid-line-two"></div>
                            <div class="map-road road-one"></div>
                            <div class="map-road road-two"></div>
                            <div class="map-road road-three"></div>
                            <div class="map-park"><span>RUANG HIJAU</span></div>
                            <div class="mini-pin pin-one"><span>1</span></div>
                            <div class="mini-pin pin-two"><span>2</span></div>
                            <div class="mini-pin pin-three"><span>3</span></div>
                            <div class="map-legend"><span class="legend-dot"></span> Laporan warga</div>
                        </div>
                        <div class="map-card-bottom">
                            <div><span class="card-caption">Laporan dipublikasikan</span><strong><?= number_format((int) $stats['public_total']) ?></strong></div>
                            <div class="card-trend"><span aria-hidden="true">↗</span> Data SAFEZONE</div>
                        </div>
                    </div>
                    <div class="floating-tag tag-location"><span class="tag-icon">⌖</span><span><strong>Berbasis lokasi</strong><small>Lebih mudah dipahami</small></span></div>
                    <div class="floating-tag tag-community"><span class="community-icon" aria-hidden="true">◎</span><span><strong>Suara komunitas</strong><small>Terlihat bersama</small></span></div>
                    <div class="hero-sparkle sparkle-one" aria-hidden="true">✳</div>
                    <div class="hero-sparkle sparkle-two" aria-hidden="true">✳</div>
                </div>
            </div>
            <div class="hero-bottom-line" aria-hidden="true"></div>
        </section>

        <section class="stats-section" aria-label="Statistik laporan SAFEZONE">
            <div class="container stats-grid">
                <div class="stat-intro"><span class="section-kicker">GAMBARAN SAAT INI</span><p>Transparan sejak<br>laporan pertama.</p></div>
                <div class="stat-item"><strong><?= number_format((int) $stats['total']) ?></strong><span>Laporan tercatat</span></div>
                <div class="stat-item"><strong><?= number_format((int) $stats['public_total']) ?></strong><span>Laporan dipublikasikan</span></div>
                <div class="stat-item"><strong><?= number_format((int) $stats['completed_total']) ?></strong><span>Ditandai selesai</span></div>
                <div class="stat-disclaimer">Angka berasal dari database SAFEZONE dan diperbarui saat halaman dibuka.</div>
            </div>
        </section>

        <section class="section how-section" id="cara-kerja">
            <div class="container">
                <div class="section-heading heading-split">
                    <div><span class="section-kicker">LANGKAH YANG JELAS</span><h2>Kepedulian yang<br><span>punya arah.</span></h2></div>
                    <p>SAFEZONE membantu informasi masalah di sekitar tersusun dan mudah dipantau. Setiap pembaruan status perlu dicatat dengan bertanggung jawab.</p>
                </div>
                <div class="steps-grid">
                    <article class="step-card">
                        <span class="step-number">01</span>
                        <span class="step-icon icon-pin" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="10" stroke="currentColor" stroke-width="1.5"/><circle cx="16" cy="16" r="4" stroke="currentColor" stroke-width="1.8"/><circle cx="16" cy="16" r="1.6" fill="currentColor"/><path d="M16 3v4M16 25v4M3 16h4M25 16h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                        </span>
                        <h3>Laporkan</h3>
                        <p>Bagikan masalah, lokasi, dan informasi pendukung agar konteksnya mudah dipahami.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">02</span>
                        <span class="step-icon icon-check" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none"><rect x="6" y="7" width="20" height="18" rx="4" stroke="currentColor" stroke-width="1.7"/><path d="m11 16 3.2 3.2L21 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M10 11h12" stroke="currentColor" stroke-width="1.2" opacity=".5"/></svg>
                        </span>
                        <h3>Ditinjau</h3>
                        <p>Admin SAFEZONE meninjau kelengkapan laporan sebelum menampilkannya ke publik.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">03</span>
                        <span class="step-icon icon-eye" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none"><path d="M4 16s4.5-7 12-7 12 7 12 7-4.5 7-12 7S4 16 4 16Z" stroke="currentColor" stroke-width="1.7"/><circle cx="16" cy="16" r="3.5" stroke="currentColor" stroke-width="1.8"/><circle cx="16" cy="16" r="1" fill="currentColor"/></svg>
                        </span>
                        <h3>Pantau</h3>
                        <p>Lihat status dan riwayat pembaruan tanpa menganggap penanganan instansi telah terjadi.</p>
                    </article>
                    <div class="steps-connector" aria-hidden="true"><span>→</span><span>→</span></div>
                </div>
            </div>
        </section>

        <section class="section categories-section" id="kategori">
            <div class="container">
                <div class="section-heading heading-row">
                    <div><span class="section-kicker">APA YANG BISA DILAPORKAN</span><h2>Masalah sekitar,<br><span>satu ruang bersama.</span></h2></div>
                    <p>Mulai dari jalan hingga fasilitas umum, pilih kategori yang paling sesuai dengan kondisi yang ditemukan.</p>
                </div>
                <div class="category-grid">
                    <?php foreach ($categories as $index => $category): ?>
                        <div class="category-card">
                            <span class="category-index"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span class="category-symbol category-icon-<?= e($category['slug']) ?>" aria-hidden="true"><?= categoryIcon($category['slug']) ?></span>
                            <h3><?= e($category['name']) ?></h3>
                            <span class="category-arrow" aria-hidden="true">↗</span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$categories): ?>
                        <p class="empty-inline">Kategori laporan belum tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="section map-section" id="peta-laporan">
            <div class="container">
                <div class="section-heading heading-row map-heading">
                    <div><span class="section-kicker">PETA KOMUNITAS</span><h2>Lihat yang terjadi<br><span>di sekitar kita.</span></h2></div>
                    <div class="map-heading-side">
                        <p>Marker hanya menampilkan laporan yang sudah ditinjau dan dipublikasikan di SAFEZONE.</p>
                        <div class="map-status-key map-zone-legend" aria-label="Legenda zona status laporan">
                            <span><i class="zone-verified"></i> Terverifikasi</span>
                            <span><i class="zone-forwarded"></i> Diteruskan</span>
                            <span><i class="zone-progress"></i> Ditangani</span>
                            <span><i class="zone-completed"></i> Selesai</span>
                        </div>
                    </div>
                </div>
                <form class="public-map-filter" id="public-map-filter">
                    <div class="map-filter-field map-filter-search">
                        <label for="map-search">Cari laporan</label>
                        <input id="map-search" type="search" placeholder="Judul, kategori, status, atau wilayah">
                    </div>
                    <div class="map-filter-field">
                        <label for="map-category">Kategori</label>
                        <select id="map-category">
                            <option value="">Semua kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category['name']) ?>"><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="map-filter-field">
                        <label for="map-status">Status</label>
                        <select id="map-status">
                            <option value="">Semua status</option>
                            <?php foreach ($statusLabels as $statusValue => $statusLabel): ?>
                                <option value="<?= e($statusValue) ?>"><?= e($statusLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="map-filter-reset" id="map-filter-reset" type="button">Atur ulang</button>
                </form>
                <div class="map-panel">
                    <div id="report-map" class="report-map" role="application" aria-label="Peta interaktif laporan yang dipublikasikan"></div>
                    <div class="map-overlay-label"><span class="map-overlay-icon">⌖</span><span><strong>Area Indonesia</strong><small>Peta laporan SAFEZONE</small></span></div>
                    <div class="map-scale-note">Peta gelap © Esri</div>
                </div>
                <div class="map-footnote">
                    <span id="public-map-result-count"><?= number_format((int) $stats['public_total']) ?> laporan dipublikasikan</span>
                    <span>Lokasi marker mengikuti koordinat yang dikirim bersama laporan.</span>
                </div>
                <div class="map-search-results" id="public-map-results" aria-live="polite"></div>
            </div>
        </section>

        <section class="section latest-section">
            <div class="latest-globe-field" aria-hidden="true">
                <div class="latest-globe">
                    <span class="globe-glow"></span>
                    <span class="globe-grid globe-latitude latitude-one"></span>
                    <span class="globe-grid globe-latitude latitude-two"></span>
                    <span class="globe-grid globe-latitude latitude-three"></span>
                    <span class="globe-grid globe-longitude longitude-one"></span>
                    <span class="globe-grid globe-longitude longitude-two"></span>
                    <span class="globe-land land-one"></span>
                    <span class="globe-land land-two"></span>
                    <span class="globe-land land-three"></span>
                    <span class="globe-orbit orbit-a"></span>
                    <span class="globe-orbit orbit-b"></span>
                    <span class="globe-location location-one"></span>
                    <span class="globe-location location-two"></span>
                    <span class="globe-location location-three"></span>
                </div>
            </div>
            <div class="container latest-content">
                <div class="section-heading heading-row latest-heading">
                    <div><span class="section-kicker">PEMBARUAN TERBARU</span><h2>Laporan terbaru<br><span>yang dipublikasikan.</span></h2></div>
                    <a class="text-link" href="#peta-laporan">Jelajahi peta <span aria-hidden="true">↗</span></a>
                </div>
                <?php if ($latestReports): ?>
                    <div class="report-grid">
                        <?php foreach ($latestReports as $report): ?>
                            <article class="report-card">
                                <div class="report-card-top">
                                    <span class="report-category"><?= e($report['category_name']) ?></span>
                                    <span class="report-status status-<?= e($report['status']) ?>"><?= e($statusLabels[$report['status']] ?? 'Diperbarui') ?></span>
                                </div>
                                <h3><?= e($report['title']) ?></h3>
                                <p><?= e(mb_strimwidth($report['description'], 0, 130, '…', 'UTF-8')) ?></p>
                                <div class="report-card-meta">
                                    <span>⌖ <?= e($report['administrative_label'] ?: $report['location_label'] ?: 'Lokasi pada peta') ?></span>
                                    <time datetime="<?= e($report['created_at']) ?>"><?= e(date('d M Y', strtotime($report['created_at']))) ?></time>
                                </div>
                                <a class="text-link report-card-detail-link" href="pages/detail-laporan.php?id=<?= (int) $report['id'] ?>">
                                    Baca detail &amp; komentar <span aria-hidden="true">↗</span>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-reports">
                        <div class="empty-radar" aria-hidden="true">
                            <span class="radar-ring ring-one"></span>
                            <span class="radar-ring ring-two"></span>
                            <span class="radar-sweep"></span>
                            <span class="radar-core"><svg viewBox="0 0 32 32" fill="none"><circle cx="16" cy="16" r="4" stroke="currentColor" stroke-width="1.8"/><circle cx="16" cy="16" r="1.5" fill="currentColor"/><path d="M16 5v5M16 22v5M5 16h5M22 16h5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg></span>
                            <span class="radar-point point-one"></span>
                            <span class="radar-point point-two"></span>
                            <span class="radar-point point-three"></span>
                        </div>
                        <h3>Belum ada laporan publik</h3>
                        <p>Laporan yang telah ditinjau akan muncul di sini. SAFEZONE tidak menampilkan laporan sebelum statusnya diverifikasi.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="closing-section">
            <div class="container closing-inner">
                <div><span class="section-kicker">RUANG BERSAMA KITA</span><h2>Perubahan dimulai<br>dengan <span>memperhatikan.</span></h2></div>
                <a class="button button-light" href="#cara-kerja">Pelajari cara kerja <span aria-hidden="true">↗</span></a>
                <div class="closing-radar" aria-hidden="true">
                    <span class="closing-orbit closing-orbit-one"></span>
                    <span class="closing-orbit closing-orbit-two"></span>
                    <span class="closing-orbit closing-orbit-three"></span>
                    <span class="closing-node node-one"></span>
                    <span class="closing-node node-two"></span>
                    <span class="closing-node node-three"></span>
                    <span class="closing-core"></span>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-main">
            <div class="footer-brand-block">
                <a class="brand brand-footer" href="#top">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none">
                            <path d="M16 3.5 26 7v7.4c0 6.4-4.1 11.6-10 14.1C10.1 26 6 20.8 6 14.4V7l10-3.5Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                            <path d="m11.5 15.8 3 3 6.3-6.4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="brand-name">SAFEZONE<span>.</span></span>
                </a>
                <p>Report. Track. Make Your Surroundings Safer.</p>
            </div>
            <div class="footer-disclaimer">
                <strong>Platform independen</strong>
                <p>SAFEZONE bukan instansi pemerintah. Status laporan mencerminkan informasi yang tercatat di platform dan bukan jaminan bahwa pihak lain telah menerima atau menangani laporan.</p>
            </div>
            <div class="footer-links"><a href="#cara-kerja">Cara kerja</a><a href="#kategori">Kategori</a><a href="#peta-laporan">Peta laporan</a></div>
        </div>
        <div class="container footer-bottom"><span>© <?= date('Y') ?> SAFEZONE</span><span>Dibangun untuk lingkungan yang lebih peduli.</span></div>
    </footer>

    <script>
        window.SAFEZONE_REPORTS = <?= $mapReportsJson ?>;
        window.SAFEZONE_STATUS_LABELS = <?= json_encode($statusLabelsForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/app.js?v=20261203-3"></script>
</body>
</html>
