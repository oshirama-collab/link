<?php
require __DIR__ . '/db.php';

$files = db()->query(
    'SELECT id, title, original_name, size, created_at FROM files WHERE is_visible = 1 ORDER BY created_at DESC, id DESC'
)->fetchAll();

$totalFiles = count($files);
$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links WHERE is_visible = 1')->fetchColumn();
$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes WHERE is_public = 1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berkas &amp; Aplikasi &middot; Tautan Penting</title>
    <meta name="description" content="Kumpulan berkas dan aplikasi yang bisa diunduh langsung.">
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
            <a class="page-tab is-active" href="berkas" aria-current="page">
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
            <p class="eyebrow">Halaman Berkas</p>
            <h1>Berkas &amp; Aplikasi</h1>
            <p class="hero-sub">Setiap kartu menampilkan judul dan nama berkas. Klik tombol <strong>Unduh</strong> untuk menyimpannya.</p>
            <p class="hero-meta"><?= $totalFiles ?> berkas tersedia</p>
        </section>

        <?php if (!$files): ?>
            <div class="empty-state">
                <div class="empty-icon">+</div>
                <h2>Belum ada berkas</h2>
                <p>Admin belum mengunggah berkas atau aplikasi. Sementara itu, Anda bisa melihat halaman tautan.</p>
                <div class="empty-actions">
                    <a class="btn btn-primary" href="./">Lihat Tautan Penting</a>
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
                <input type="search" class="search-input" data-search-input placeholder="Cari berkas atau aplikasi..." aria-label="Cari berkas atau aplikasi" autocomplete="off" spellcheck="false">
                <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 6l12 12"></path>
                        <path d="M18 6L6 18"></path>
                    </svg>
                </button>
                <span class="search-count" data-search-count aria-live="polite" hidden></span>
            </div>
            <p class="search-empty" data-search-empty hidden>Tidak ada berkas yang cocok. Coba kata kunci lain.</p>

            <section class="link-grid" aria-label="Daftar berkas">
                <?php foreach ($files as $file): ?>
                    <article class="link-card file-card" data-search-item data-search="<?= e($file['title'] . ' ' . $file['original_name'] . ' ' . file_extension($file['original_name'])) ?>">
                        <div class="link-card-head">
                            <h2 class="link-title"><?= e($file['title']) ?></h2>
                            <span class="file-ext"><?= e(file_extension($file['original_name'])) ?></span>
                        </div>
                        <p class="file-name" title="<?= e($file['original_name']) ?>"><?= e($file['original_name']) ?></p>
                        <div class="link-card-foot">
                            <span class="link-date"><?= e(format_file_size((int) $file['size'])) ?> &middot; <?= e(format_date_id($file['created_at'])) ?></span>
                            <a class="btn btn-primary btn-sm" href="download?id=<?= (int) $file['id'] ?>">
                                Unduh
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3v12"></path>
                                    <path d="M7 10l5 5 5-5"></path>
                                    <path d="M5 21h14"></path>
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
