<?php

require __DIR__ . '/../includes/session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$flash = safezoneTakeFlash();
$oldInput = $_SESSION['auth_old_input'] ?? [];
unset($_SESSION['auth_old_input']);
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Akun — SAFEZONE</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
    <link rel="stylesheet" href="../assets/css/theme.css?v=20261126-1">
</head>
<body class="auth-page">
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
            <a class="auth-back-link" href="../index.php">← Kembali ke beranda</a>
        </div>
    </header>

    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="register-title">
            <div class="auth-panel-heading">
                <span class="section-kicker">BERGABUNG DENGAN KOMUNITAS</span>
                <h1 id="register-title">Buat akun<br><span>SAFEZONE.</span></h1>
                <p>Daftar untuk mulai berpartisipasi dan mengikuti laporan di sekitar Anda.</p>
            </div>

            <?php if ($flash): ?>
                <div class="auth-alert alert-<?= $escape($flash['type'] ?? 'error') ?>" role="alert">
                    <?= $escape($flash['message'] ?? '') ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" action="../actions/register.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" maxlength="100" autocomplete="name" value="<?= $escape($oldInput['name'] ?? '') ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="191" autocomplete="email" value="<?= $escape($oldInput['email'] ?? '') ?>" required>

                <div class="auth-location-heading">
                    <strong>Wilayah tempat tinggal</strong>
                    <span>Pilih sesuai wilayah administrasi Indonesia.</span>
                </div>

                <label for="province_id">Provinsi</label>
                <select id="province_id" name="province_id" required>
                    <option value="">Memuat provinsi…</option>
                </select>
                <input id="province_name" name="province_name" type="hidden" value="">

                <label for="regency_id">Kabupaten / Kota</label>
                <select id="regency_id" name="regency_id" required disabled>
                    <option value="">Pilih provinsi terlebih dahulu</option>
                </select>
                <input id="regency_name" name="regency_name" type="hidden" value="">

                <label for="district_id">Kecamatan</label>
                <select id="district_id" name="district_id" required disabled>
                    <option value="">Pilih kabupaten / kota terlebih dahulu</option>
                </select>
                <input id="district_name" name="district_name" type="hidden" value="">

                <label for="village_id">Kelurahan / Desa</label>
                <select id="village_id" name="village_id" required disabled>
                    <option value="">Pilih kecamatan terlebih dahulu</option>
                </select>
                <input id="village_name" name="village_name" type="hidden" value="">

                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                <span class="field-help">Gunakan minimal 8 karakter.</span>

                <label for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>

                <button class="button button-primary auth-submit" type="submit">Buat akun <span aria-hidden="true">↗</span></button>
            </form>

            <p class="auth-switch">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
            <p class="auth-privacy">Dengan mendaftar, Anda setuju menggunakan SAFEZONE secara bertanggung jawab. Informasi akun digunakan untuk mengelola laporan dan aktivitas Anda.</p>
        </section>
        <aside class="auth-aside">
            <div class="auth-aside-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none">
                    <path d="M16 3.5 26 7v7.4c0 6.4-4.1 11.6-10 14.1C10.1 26 6 20.8 6 14.4V7l10-3.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="m11.5 15.8 3 3 6.3-6.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <span class="section-kicker">REPORT. TRACK. MAKE YOUR SURROUNDINGS SAFER.</span>
            <h2>Hal kecil yang diperhatikan bisa membawa perubahan.</h2>
            <p>SAFEZONE adalah platform independen untuk menyampaikan dan memantau informasi masalah lingkungan serta fasilitas umum.</p>
            <span class="auth-aside-bottom">Platform independen · Komunitas peduli</span>
        </aside>
    </main>
    <script src="../assets/js/account-location.js?v=20261124-5"></script>
</body>
</html>
