<?php
require __DIR__ . '/db.php';

$links = db()->query(
    'SELECT id, title, url, created_at FROM links WHERE is_visible = 1 ORDER BY created_at DESC, id DESC'
)->fetchAll();

$totalLinks = count($links);
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files WHERE is_visible = 1')->fetchColumn();
$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes WHERE is_public = 1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tautan Penting</title>
    <meta name="description" content="Kumpulan tautan penting yang bisa dikunjungi langsung.">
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
            <a class="page-tab is-active" href="./" aria-current="page">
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
            <a class="page-tab" href="catatan">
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
            <p class="eyebrow">Halaman Tautan</p>
            <h1>Tautan Penting</h1>
            <p class="hero-sub">Klik tombol <strong>Kunjungi</strong> pada kartu untuk membuka tautan di tab baru.</p>
            <p class="hero-meta"><?= $totalLinks ?> tautan aktif</p>
        </section>

        <?php if (!$links): ?>
            <div class="empty-state">
                <div class="empty-icon">+</div>
                <h2>Belum ada tautan</h2>
                <p>Admin belum menambahkan tautan yang ditampilkan. Sementara itu, Anda bisa melihat halaman berkas.</p>
                <div class="empty-actions">
                    <a class="btn btn-primary" href="berkas">Lihat Berkas &amp; Aplikasi</a>
                    <a class="btn btn-ghost" href="login">Masuk sebagai Admin</a>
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
                <input type="search" class="search-input" data-search-input placeholder="Cari tautan berdasarkan judul atau URL..." aria-label="Cari tautan" autocomplete="off" spellcheck="false">
                <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 6l12 12"></path>
                        <path d="M18 6L6 18"></path>
                    </svg>
                </button>
                <span class="search-count" data-search-count aria-live="polite" hidden></span>
            </div>
            <p class="search-empty" data-search-empty hidden>Tidak ada tautan yang cocok. Coba kata kunci lain.</p>

            <section class="link-grid" aria-label="Daftar tautan">
                <?php foreach ($links as $link): ?>
                    <article class="link-card" data-search-item data-search="<?= e($link['title'] . ' ' . $link['url']) ?>">
                        <div class="link-card-head">
                            <h2 class="link-title"><?= e($link['title']) ?></h2>
                            <span class="badge badge-live">Aktif</span>
                        </div>
                        <p class="link-url" title="<?= e($link['url']) ?>"><?= e($link['url']) ?></p>
                        <div class="link-card-foot">
                            <span class="link-date">Ditambahkan <?= e(format_date_id($link['created_at'])) ?></span>
                            <a class="btn btn-primary btn-sm"
                               href="<?= e($link['url']) ?>"
                               target="_blank"
                               rel="noopener noreferrer">
                                Kunjungi
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 17L17 7"></path>
                                    <path d="M8 7h9v9"></path>
                                </svg>
                            </a>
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
