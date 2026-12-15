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

$categoryStatement = $pdo->query(
    'SELECT id, name, slug, is_active, created_at
     FROM categories
     ORDER BY is_active DESC, name ASC'
);
$categories = $categoryStatement->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Kategori — SAFEZONE Admin</title>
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
                <a href="pengguna.php">Kelola pengguna</a>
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
                <span class="section-kicker">PENGELOLAAN DATA</span>
                <h1>Kelola kategori</h1>
                <p>Atur kategori yang tersedia saat warga membuat laporan.</p>
            </div>
            <span class="admin-indicator"><i></i> Area admin</span>
        </div>

        <div class="category-admin-grid">
            <aside class="category-add-card">
                <span class="section-kicker">KATEGORI BARU</span>
                <h2 style="margin:8px 0 16px;font:700 18px var(--font-heading)">Tambah kategori</h2>
                <form class="category-add-form" action="../actions/manage_category.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                    <input type="hidden" name="operation" value="add">
                    <div class="category-field">
                        <label for="category-name">Nama kategori</label>
                        <input id="category-name" name="name" type="text" minlength="2" maxlength="100" placeholder="Contoh: Kebisingan" required>
                    </div>
                    <div class="category-field">
                        <label for="category-slug">Slug</label>
                        <input id="category-slug" name="slug" type="text" maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="kebisingan">
                    </div>
                    <button class="button button-primary" type="submit">Tambah kategori <span aria-hidden="true">↗</span></button>
                </form>
            </aside>

            <section class="category-list-card" aria-label="Daftar kategori">
                <?php foreach ($categories as $category): ?>
                    <article class="category-admin-card">
                        <form action="../actions/manage_category.php" method="post" style="display:contents">
                            <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                            <input type="hidden" name="operation" value="update">
                            <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                            <div class="category-field">
                                <label for="name-<?= (int) $category['id'] ?>">Nama</label>
                                <input id="name-<?= (int) $category['id'] ?>" name="name" type="text" minlength="2" maxlength="100" value="<?= $escape($category['name']) ?>" required>
                            </div>
                            <div class="category-field">
                                <label for="slug-<?= (int) $category['id'] ?>">Slug</label>
                                <input id="slug-<?= (int) $category['id'] ?>" name="slug" type="text" maxlength="100" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?= $escape($category['slug']) ?>" required>
                            </div>
                            <button class="category-save-button" type="submit">Simpan</button>
                        </form>
                        <div>
                            <span class="<?= (int) $category['is_active'] === 1 ? 'category-active' : 'category-inactive' ?>">
                                <?= (int) $category['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                            <form action="../actions/manage_category.php" method="post" style="margin:7px 0 0">
                                <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                                <input type="hidden" name="operation" value="toggle">
                                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                                <button class="category-toggle-button" type="submit"><?= (int) $category['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>
    </main>
</body>
</html>
