<?php

require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id'])) {
    safezoneSetFlash('error', 'Silakan masuk terlebih dahulu untuk membuat laporan.');
    header('Location: masuk.php');
    exit;
}

if (($_SESSION['user_role'] ?? 'user') !== 'user') {
    safezoneSetFlash('error', 'Fitur ini tersedia untuk akun warga.');
    header('Location: ../index.php');
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$categoryStatement = $pdo->query(
    'SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name'
);
$categories = $categoryStatement->fetchAll();
$flash = safezoneTakeFlash();
$oldInput = $_SESSION['report_old_input'] ?? [];
unset($_SESSION['report_old_input']);
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Buat laporan masalah lingkungan atau fasilitas umum di SAFEZONE.">
    <title>Buat Laporan — SAFEZONE</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261124-4">
    <link rel="stylesheet" href="../assets/css/report-form.css?v=20261126-2">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261126-1">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body class="report-form-page">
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
                <a href="dashboard.php">Dashboard saya</a>
                <form action="../actions/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                    <button class="nav-logout" type="submit">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="container report-form-main">
        <a class="report-back-link" href="dashboard.php">← Kembali ke dashboard</a>
        <div class="report-intro">
            <span class="section-kicker">BAGIKAN INFORMASI DENGAN JELAS</span>
            <h1>Buat laporan</h1>
            <p>Lengkapi detail masalah dan tandai lokasinya. Laporan baru akan menunggu tinjauan admin SAFEZONE sebelum ditampilkan kepada publik.</p>
        </div>

        <?php if ($flash): ?>
            <div class="report-alert alert-<?= $escape($flash['type'] ?? 'error') ?>" role="alert">
                <?= $escape($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <form class="report-form" id="report-form" action="../actions/create_report.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">

            <section class="form-section" aria-labelledby="detail-title">
                <div class="form-section-heading">
                    <span class="form-step">01</span>
                    <div><h2 id="detail-title">Ceritakan masalahnya</h2><p>Berikan informasi yang spesifik dan mudah dipahami.</p></div>
                </div>

                <label for="title">Judul laporan <span>*</span></label>
                <input id="title" name="title" type="text" maxlength="150" value="<?= $escape($oldInput['title'] ?? '') ?>" placeholder="Contoh: Lampu jalan mati di Jalan Melati" required>

                <label for="category_id">Kategori <span>*</span></label>
                <select id="category_id" name="category_id" required>
                    <option value="">Pilih kategori masalah</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) ($oldInput['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= $escape($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="description">Deskripsi <span>*</span></label>
                <textarea id="description" name="description" rows="5" minlength="20" maxlength="5000" placeholder="Jelaskan kondisi, dampak, dan informasi penting lainnya." required><?= $escape($oldInput['description'] ?? '') ?></textarea>
                <span class="form-help">Minimal 20 karakter. Hindari mencantumkan data pribadi orang lain.</span>

                <label for="photo">Foto bukti <span class="optional-label">Opsional</span></label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <span class="form-help">Format JPG, PNG, atau WebP. Maksimal 5 MB.</span>
            </section>

            <section class="form-section" aria-labelledby="location-title">
                <div class="form-section-heading">
                    <span class="form-step">02</span>
                    <div><h2 id="location-title">Tandai lokasi</h2><p>Cari alamat atau masukkan koordinat, lalu periksa posisi pin di peta.</p></div>
                </div>

                <label for="location_label">Alamat atau penanda lokasi <span class="optional-label">Opsional</span></label>
                <div class="location-search-row">
                    <input id="location_label" name="location_label" type="text" maxlength="255" value="<?= $escape($oldInput['location_label'] ?? '') ?>" placeholder="Contoh: Jalan Melati, Kelurahan, Kota">
                    <button class="button button-outline location-search-button" id="search-location" type="button">Cari &amp; tandai</button>
                </div>
                <span class="form-help">Cari alamat untuk memindahkan pin. Periksa kembali titik di peta; hasil pencarian bisa kurang tepat.</span>
                <span class="location-search-attribution">Pencarian alamat oleh <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">© OpenStreetMap contributors</a>.</span>

                <div class="location-coordinate-entry">
                    <span class="coordinate-entry-heading">Atau masukkan titik koordinat</span>
                    <div class="location-coordinate-row">
                        <div class="coordinate-field">
                            <label for="manual-latitude">Latitude</label>
                            <input id="manual-latitude" type="number" min="-90" max="90" step="any" inputmode="decimal" placeholder="Contoh: -6.2088">
                        </div>
                        <div class="coordinate-field">
                            <label for="manual-longitude">Longitude</label>
                            <input id="manual-longitude" type="number" min="-180" max="180" step="any" inputmode="decimal" placeholder="Contoh: 106.8456">
                        </div>
                        <button class="button button-outline coordinate-submit-button" id="apply-coordinates" type="button">Tandai koordinat</button>
                    </div>
                    <span class="form-help">Isi latitude dan longitude, lalu tekan Tandai koordinat. Anda juga bisa mengeklik peta atau menggunakan GPS.</span>
                </div>

                <div class="location-actions">
                    <button class="button button-outline" id="use-current-location" type="button">Gunakan lokasi saya <span aria-hidden="true">⌖</span></button>
                    <span id="location-status" class="location-status" aria-live="polite">Lokasi belum dipilih.</span>
                </div>
                <div id="report-location-map" class="report-location-map" role="application" aria-label="Pilih lokasi laporan pada peta"></div>
                <input id="latitude" name="latitude" type="hidden" value="<?= $escape($oldInput['latitude'] ?? '') ?>">
                <input id="longitude" name="longitude" type="hidden" value="<?= $escape($oldInput['longitude'] ?? '') ?>">
                <input id="province" name="province" type="hidden" value="<?= $escape($oldInput['province'] ?? '') ?>">
                <input id="regency" name="regency" type="hidden" value="<?= $escape($oldInput['regency'] ?? '') ?>">
                <input id="district" name="district" type="hidden" value="<?= $escape($oldInput['district'] ?? '') ?>">
                <input id="village" name="village" type="hidden" value="<?= $escape($oldInput['village'] ?? '') ?>">
                <input id="administrative_label" name="administrative_label" type="hidden" value="<?= $escape($oldInput['administrative_label'] ?? '') ?>">

                <div class="location-region" aria-live="polite">
                    <span class="location-region-label">Wilayah hasil peta</span>
                    <strong id="location-region-value"><?= $escape($oldInput['administrative_label'] ?? 'Belum ditentukan') ?></strong>
                </div>
            </section>

            <div class="report-confirmation">
                <span class="confirmation-icon" aria-hidden="true">i</span>
                <p>Laporan yang dikirim akan berstatus <strong>Menunggu Verifikasi</strong>. SAFEZONE tidak otomatis meneruskan laporan kepada instansi lain.</p>
            </div>
            <div id="form-error" class="report-alert alert-error form-validation-error" role="alert" hidden></div>
            <button class="button button-primary report-submit" type="submit">Kirim untuk ditinjau <span aria-hidden="true">↗</span></button>
        </form>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../assets/js/report-form.js?v=20261126-3"></script>
</body>
</html>
