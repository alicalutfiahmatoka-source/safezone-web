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

$commentSelect = 'SELECT report_comments.id, report_comments.report_id,
                         report_comments.body, report_comments.photo_path, report_comments.status,
                         report_comments.created_at, users.name AS commenter_name,
                         reports.title AS report_title
                  FROM report_comments
                  INNER JOIN users ON users.id = report_comments.user_id
                  INNER JOIN reports ON reports.id = report_comments.report_id';

$pendingStatement = $pdo->query(
    $commentSelect . " WHERE report_comments.status = 'pending'
                       ORDER BY report_comments.created_at ASC
                       LIMIT 100"
);
$pendingComments = $pendingStatement->fetchAll();

$approvedStatement = $pdo->query(
    $commentSelect . " WHERE report_comments.status = 'approved'
                       ORDER BY report_comments.created_at DESC
                       LIMIT 100"
);
$approvedComments = $approvedStatement->fetchAll();

$flash = safezoneTakeFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Moderasi Komentar — SAFEZONE</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261203-3">
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203-3">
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
                <a href="komentar.php" aria-current="page">Moderasi komentar</a>
                <a href="index.php">Verifikasi laporan</a>
                <a href="../index.php">Lihat situs</a>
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
                <span class="section-kicker">RUANG KOMUNITAS</span>
                <h1>Moderasi komentar</h1>
                <p>Setujui pengamatan warga yang relevan. Komentar tidak mengubah status resmi laporan.</p>
            </div>
            <span class="admin-indicator"><i></i> Area admin</span>
        </div>

        <section class="admin-report-section" aria-labelledby="pending-comments-title">
            <div class="admin-list-heading">
                <div>
                    <span class="section-kicker">MENUNGGU TINJAUAN</span>
                    <h2 id="pending-comments-title">Komentar menunggu</h2>
                </div>
                <span class="admin-comment-count"><?= number_format(count($pendingComments)) ?> ditampilkan</span>
            </div>

            <?php if ($pendingComments): ?>
                <div class="admin-comment-list">
                    <?php foreach ($pendingComments as $comment): ?>
                        <article class="admin-comment-card">
                            <div class="admin-comment-heading">
                                <div>
                                    <h3><?= $escape($comment['report_title']) ?></h3>
                                    <span><?= $escape($comment['commenter_name']) ?> · <?= $escape(date('d M Y H:i', strtotime($comment['created_at']))) ?></span>
                                </div>
                                <a href="../pages/detail-laporan.php?id=<?= (int) $comment['report_id'] ?>" target="_blank" rel="noopener noreferrer">Lihat laporan ↗</a>
                            </div>
                            <p class="admin-comment-body"><?= nl2br($escape($comment['body'])) ?></p>
                            <?php if ($comment['photo_path']): ?>
                                <a class="admin-comment-evidence" href="../pages/foto-komentar.php?id=<?= (int) $comment['id'] ?>" target="_blank" rel="noopener noreferrer">
                                    <img src="../pages/foto-komentar.php?id=<?= (int) $comment['id'] ?>" alt="Foto bukti komentar pada laporan <?= $escape($comment['report_title']) ?>">
                                    <span>Buka foto ukuran penuh ↗</span>
                                </a>
                            <?php endif; ?>
                            <a class="admin-comment-report-link" href="index.php?report_id=<?= (int) $comment['report_id'] ?>#report-<?= (int) $comment['report_id'] ?>">Buka kontrol status laporan ↗</a>
                            <form class="admin-comment-actions" action="../actions/moderate_comment.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                <button class="button button-primary" type="submit" name="new_status" value="approved">Setujui &amp; tampilkan</button>
                                <button class="button button-outline" type="submit" name="new_status" value="rejected">Tolak</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="admin-empty">
                    <span class="empty-mark" aria-hidden="true">✓</span>
                    <h3>Tidak ada komentar yang menunggu</h3>
                    <p>Komentar baru dari pengguna akan muncul di sini.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-report-section" aria-labelledby="approved-comments-title">
            <div class="admin-list-heading">
                <div>
                    <span class="section-kicker">SUDAH DIPUBLIKASIKAN</span>
                    <h2 id="approved-comments-title">Komentar tampil</h2>
                </div>
                <span class="admin-comment-count"><?= number_format(count($approvedComments)) ?> terbaru</span>
            </div>

            <?php if ($approvedComments): ?>
                <div class="admin-comment-list">
                    <?php foreach ($approvedComments as $comment): ?>
                        <article class="admin-comment-card">
                            <div class="admin-comment-heading">
                                <div>
                                    <h3><?= $escape($comment['report_title']) ?></h3>
                                    <span><?= $escape($comment['commenter_name']) ?> · <?= $escape(date('d M Y H:i', strtotime($comment['created_at']))) ?></span>
                                </div>
                                <a href="../pages/detail-laporan.php?id=<?= (int) $comment['report_id'] ?>" target="_blank" rel="noopener noreferrer">Lihat laporan ↗</a>
                            </div>
                            <p class="admin-comment-body"><?= nl2br($escape($comment['body'])) ?></p>
                            <?php if ($comment['photo_path']): ?>
                                <a class="admin-comment-evidence" href="../pages/foto-komentar.php?id=<?= (int) $comment['id'] ?>" target="_blank" rel="noopener noreferrer">
                                    <img src="../pages/foto-komentar.php?id=<?= (int) $comment['id'] ?>" alt="Foto bukti komentar pada laporan <?= $escape($comment['report_title']) ?>">
                                    <span>Buka foto ukuran penuh ↗</span>
                                </a>
                            <?php endif; ?>
                            <a class="admin-comment-report-link" href="index.php?report_id=<?= (int) $comment['report_id'] ?>#report-<?= (int) $comment['report_id'] ?>">Buka kontrol status laporan ↗</a>
                            <form class="admin-comment-actions" action="../actions/moderate_comment.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= $escape(safezoneCsrfToken()) ?>">
                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                <button class="button button-outline" type="submit" name="new_status" value="rejected">Sembunyikan komentar</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="admin-comment-empty">Belum ada komentar yang disetujui.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
