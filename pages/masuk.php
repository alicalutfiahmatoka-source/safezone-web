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
    <title>Masuk — SAFEZONE</title>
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

    <main class="auth-shell auth-shell-login">
        <section class="auth-panel" aria-labelledby="login-title">
            <div class="auth-panel-heading">
                <span class="section-kicker">SENANG MELIHAT ANDA KEMBALI</span>
                <h1 id="login-title">Masuk ke<br><span>SAFEZONE.</span></h1>
                <p>Masuk untuk melanjutkan aktivitas komunitas Anda.</p>
            </div>

            <?php if ($flash): ?>
                <div class="auth-alert alert-<?= $escape($flash['type'] ?? 'error') ?>" role="alert">
                    <?= $escape($flash['message'] ?? '') ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" action="../actions/login.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="191" autocomplete="email" value="<?= $escape($oldInput['email'] ?? '') ?>" required>

                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>

                <button class="button button-primary auth-submit" type="submit">Masuk <span aria-hidden="true">↗</span></button>
            </form>

            <p class="auth-switch">Belum punya akun? <a href="daftar.php">Buat akun</a></p>
            <p class="auth-privacy">Gunakan akun Anda sendiri. Jangan bagikan kata sandi kepada orang lain.</p>
        </section>
        <aside class="auth-aside">
            <div class="auth-aside-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none">
                    <path d="M16 3.5 26 7v7.4c0 6.4-4.1 11.6-10 14.1C10.1 26 6 20.8 6 14.4V7l10-3.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="m11.5 15.8 3 3 6.3-6.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <span class="section-kicker">KEPEDULIAN TUMBUH BERSAMA</span>
            <h2>Informasi yang jelas membantu komunitas tetap terhubung.</h2>
            <p>Pantau perkembangan laporan dan tetap terinformasi melalui pembaruan yang dicatat di SAFEZONE.</p>
            <span class="auth-aside-bottom">Platform independen · Komunitas peduli</span>
        </aside>
    </main>
</body>
</html>
