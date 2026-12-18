<?php
require __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM notes WHERE id = :id');
$stmt->execute([':id' => $id]);
$note = $stmt->fetch();

$canView = $note && ((int) $note['is_public'] === 1 || is_admin());

if (!$canView) {
    http_response_code(404);
    $note = null;
}

$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes WHERE is_public = 1')->fetchColumn();
$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links WHERE is_visible = 1')->fetchColumn();
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files WHERE is_visible = 1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $note ? e($note['title']) . ' &middot; ' : '' ?>Catatan &middot; Tautan Penting</title>
    <meta name="description" content="Kumpulan catatan publik yang dibagikan admin.">
    <link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="./">
                <span class="brand-mark">TP</span>
                <span class="brand-text">Tautan Penting</span>
            </a>
            <?php if (is_admin()): ?>
                <a class="btn btn-ghost btn-sm" href="admin">Dashboard Admin</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="login">Masuk Admin</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="container page">
        <nav class="page-tabs" aria-label="Pilih halaman">
            <a class="page-tab" href="./">
                <span class="page-tab-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"></path>
                        <path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"></path>
                    </svg>
                </span>
                <span class="page-tab-text">
                    <span class="page-tab-title">Tautan</span>
                    <span class="page-tab-note">Link URL</span>
                </span>
                <span class="tab-count"><?= $totalLinks ?></span>
            </a>
            <a class="page-tab" href="berkas">
                <span class="page-tab-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3v12"></path>
                        <path d="M7 10l5 5 5-5"></path>
                        <path d="M5 21h14"></path>
                    </svg>
                </span>
                <span class="page-tab-text">
                    <span class="page-tab-title">Berkas</span>
                    <span class="page-tab-note">Aplikasi &amp; Dokumen</span>
                </span>
                <span class="tab-count"><?= $totalFiles ?></span>
            </a>
            <a class="page-tab is-active" href="catatan" aria-current="page">
                <span class="page-tab-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5h16"></path>
                        <path d="M4 10h16"></path>
                        <path d="M4 15h10"></path>
                        <path d="M4 20h7"></path>
                    </svg>
                </span>
                <span class="page-tab-text">
                    <span class="page-tab-title">Catatan</span>
                    <span class="page-tab-note">Informasi Publik</span>
                </span>
                <span class="tab-count"><?= $totalNotes ?></span>
            </a>
        </nav>

        <?php if (!$note): ?>
            <div class="empty-state">
                <div class="empty-icon">?</div>
                <h2>Catatan tidak ditemukan</h2>
                <p>Catatan ini tidak tersedia atau hanya dapat diakses oleh admin.</p>
                <div class="empty-actions">
                    <a class="btn btn-primary" href="catatan">Lihat Semua Catatan</a>
                    <a class="btn btn-ghost" href="./">Kembali ke Tautan</a>
                </div>
            </div>
        <?php else: ?>
            <section class="page-head">
                <div>
                    <p class="eyebrow">Detail Catatan</p>
                    <h1><?= e($note['title']) ?></h1>
                    <p class="page-sub">Ditulis <?= e(format_date_id($note['created_at'], true)) ?><?= $note['updated_at'] ? ' &middot; Diperbarui ' . e(format_date_id($note['updated_at'], true)) : '' ?>.</p>
                </div>
            </section>

            <article class="note-card">
                <div class="link-card-head">
                    <h2 class="link-title"><?= e($note['title']) ?></h2>
                    <?php if ((int) $note['is_public'] === 1): ?>
                        <span class="badge badge-live">Publik</span>
                    <?php else: ?>
                        <span class="badge badge-off">Khusus Admin</span>
                    <?php endif; ?>
                </div>
                <div class="note-content"><?= nl2br(e($note['content'])) ?></div>
                <div class="note-detail-actions">
                    <button type="button" class="btn btn-primary" data-copy="<?= e($note['content']) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="9" y="9" width="12" height="12" rx="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        <span data-copy-label>Salin Isi Catatan</span>
                    </button>
                    <a class="btn btn-ghost" href="catatan">Kembali ke Daftar</a>
                    <?php if (is_admin()): ?>
                        <a class="btn btn-ghost" href="edit-note?id=<?= (int) $note['id'] ?>">Edit Catatan</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>&copy; <?= date('Y') ?> Tautan Penting</span>
            <div class="footer-links">
                <a href="./">Tautan</a>
                <a href="berkas">Berkas &amp; Aplikasi</a>
                <a href="catatan">Catatan</a>
                <a href="login">Area Admin</a>
            </div>
        </div>
    </footer>

    <script src="<?= e(asset('assets/app.js')) ?>"></script>
</body>
</html>
