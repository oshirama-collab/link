<?php
require __DIR__ . '/db.php';
require_admin();

$flash = take_flash();

$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links')->fetchColumn();
$visibleLinks = (int) db()->query('SELECT COUNT(*) FROM links WHERE is_visible = 1')->fetchColumn();
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files')->fetchColumn();
$visibleFiles = (int) db()->query('SELECT COUNT(*) FROM files WHERE is_visible = 1')->fetchColumn();
$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes')->fetchColumn();
$publicNotes = (int) db()->query('SELECT COUNT(*) FROM notes WHERE is_public = 1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin &middot; Tautan Penting</title>
    <link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a class="brand" href="admin">
                <span class="brand-mark">TP</span>
                <span class="brand-text">Tautan Penting</span>
            </a>
            <div class="topbar-actions">
                <a class="btn btn-ghost btn-sm" href="./" target="_blank" rel="noopener">Lihat Halaman Publik</a>
                <form method="post" action="logout" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="container page">
        <section class="page-head">
            <div>
                <p class="eyebrow">Dashboard Admin</p>
                <h1>Pusat Kendali</h1>
                <p class="page-sub">Tautan dan berkas dipisah ke halaman masing-masing agar mudah dicari dan dikelola.</p>
            </div>
            <div class="stat-row stat-row-wrap">
                <div class="stat">
                    <span class="stat-value"><?= $totalLinks ?></span>
                    <span class="stat-label">Tautan</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $visibleLinks ?></span>
                    <span class="stat-label">Tautan Tampil</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $totalFiles ?></span>
                    <span class="stat-label">Berkas</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $visibleFiles ?></span>
                    <span class="stat-label">Berkas Tampil</span>
                </div>
                <div class="stat">
                    <span class="stat-value"><?= $totalNotes ?></span>
                    <span class="stat-label">Catatan</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $publicNotes ?></span>
                    <span class="stat-label">Catatan Publik</span>
                </div>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a class="admin-nav-link is-active" href="admin" aria-current="page">Dashboard</a>
            <a class="admin-nav-link" href="admin-links">Tautan <span class="nav-count"><?= $totalLinks ?></span></a>
            <a class="admin-nav-link" href="admin-files">Berkas <span class="nav-count"><?= $totalFiles ?></span></a>
            <a class="admin-nav-link" href="admin-notes">Catatan <span class="nav-count"><?= $totalNotes ?></span></a>
        </nav>

        <div class="admin-cards">
            <section class="admin-card">
                <div class="admin-card-head">
                    <span class="admin-card-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"></path>
                            <path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Kelola Tautan</h2>
                        <p>Tambah, cari, edit, sembunyikan, atau hapus tautan yang tampil di halaman publik.</p>
                    </div>
                </div>
                <div class="admin-card-stats">
                    <span><strong><?= $totalLinks ?></strong> total</span>
                    <span><strong><?= $visibleLinks ?></strong> tampil</span>
                </div>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="admin-links#tambah">Tambah Tautan</a>
                    <a class="btn btn-ghost btn-sm" href="admin-links">Buka Daftar</a>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <span class="admin-card-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v12"></path>
                            <path d="M7 10l5 5 5-5"></path>
                            <path d="M5 21h14"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Kelola Berkas</h2>
                        <p>Unggah aplikasi atau dokumen, lalu atur mana yang bisa diunduh pengunjung.</p>
                    </div>
                </div>
                <div class="admin-card-stats">
                    <span><strong><?= $totalFiles ?></strong> total</span>
                    <span><strong><?= $visibleFiles ?></strong> tampil</span>
                </div>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="admin-files#upload">Upload Berkas</a>
                    <a class="btn btn-ghost btn-sm" href="admin-files">Buka Daftar</a>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head">
                    <span class="admin-card-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 5h16"></path>
                            <path d="M4 10h16"></path>
                            <path d="M4 15h10"></path>
                            <path d="M4 20h7"></path>
                        </svg>
                    </span>
                    <div>
                        <h2>Kelola Catatan</h2>
                        <p>Simpan catatan berisi judul dan isi, lalu atur apakah catatan bisa dilihat publik atau hanya admin.</p>
                    </div>
                </div>
                <div class="admin-card-stats">
                    <span><strong><?= $totalNotes ?></strong> total</span>
                    <span><strong><?= $publicNotes ?></strong> publik</span>
                </div>
                <div class="admin-card-actions">
                    <a class="btn btn-primary btn-sm" href="admin-notes#tambah">Simpan Catatan</a>
                    <a class="btn btn-ghost btn-sm" href="admin-notes">Buka Daftar</a>
                </div>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>&copy; <?= date('Y') ?> Tautan Penting</span>
            <span>Area Admin</span>
        </div>
    </footer>

    <script src="<?= e(asset('assets/app.js')) ?>"></script>
</body>
</html>
