<?php
require __DIR__ . '/db.php';

$notesQuery = 'SELECT id, title, content, created_at FROM notes WHERE is_public = 1 ORDER BY created_at DESC, id DESC';
$notes = db()->query($notesQuery)->fetchAll();

$totalNotes = count($notes);
$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links WHERE is_visible = 1')->fetchColumn();
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files WHERE is_visible = 1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan &middot; Tautan Penting</title>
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

        <section class="hero">
            <p class="eyebrow">Halaman Catatan</p>
            <h1>Catatan</h1>
            <p class="hero-sub">Catatan yang dibagikan admin untuk publik. Catatan khusus admin tidak ditampilkan di halaman ini.</p>
            <p class="hero-meta"><?= $totalNotes ?> catatan publik</p>
        </section>

        <?php if (!$notes): ?>
            <div class="empty-state">
                <div class="empty-icon">+</div>
                <h2>Belum ada catatan</h2>
                <p>Admin belum membagikan catatan untuk publik. Sementara itu, Anda bisa melihat halaman tautan atau berkas.</p>
                <div class="empty-actions">
                    <a class="btn btn-primary" href="./">Lihat Tautan Penting</a>
                    <a class="btn btn-ghost" href="berkas">Lihat Berkas &amp; Aplikasi</a>
                </div>
            </div>
        <?php else: ?>
            <div class="search-bar" role="search" data-search>
                <span class="search-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m20 20-3.4-3.4"></path>
                    </svg>
                </span>
                <input type="search" class="search-input" data-search-input placeholder="Cari catatan..." aria-label="Cari catatan" autocomplete="off" spellcheck="false">
                <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 6l12 12"></path>
                        <path d="M18 6L6 18"></path>
                    </svg>
                </button>
                <span class="search-count" data-search-count aria-live="polite" hidden></span>
            </div>
            <p class="search-empty" data-search-empty hidden>Tidak ada catatan yang cocok. Coba kata kunci lain.</p>

            <section class="note-list" aria-label="Daftar catatan">
                <?php foreach ($notes as $note): ?>
                    <article class="note-card" data-search-item data-search="<?= e($note['title'] . ' ' . $note['content']) ?>">
                        <div class="link-card-head">
                            <h2 class="link-title"><?= e($note['title']) ?></h2>
                            <span class="badge badge-live">Publik</span>
                        </div>
                        <div class="note-content"><?= nl2br(e($note['content'])) ?></div>
                        <div class="link-card-foot">
                            <span class="link-date">Ditulis <?= e(format_date_id($note['created_at'], true)) ?></span>
                            <div class="note-actions">
                                <button type="button" class="btn btn-sm btn-ghost" data-copy="<?= e($note['content']) ?>">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="9" y="9" width="12" height="12" rx="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                    <span data-copy-label>Salin</span>
                                </button>
                                <a class="btn btn-sm btn-primary" href="catatan-view?id=<?= (int) $note['id'] ?>">
                                    Lihat
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m13 6 6 6-6 6"></path>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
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
