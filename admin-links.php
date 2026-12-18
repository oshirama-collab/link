<?php
require __DIR__ . '/db.php';
require_admin();

$linkErrors = [];
$oldTitle = '';
$oldUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $input = validate_link_input($_POST);
        $oldTitle = $input['title'];
        $oldUrl = $input['url'];
        $linkErrors = $input['errors'];

        if (!$linkErrors) {
            $stmt = db()->prepare('INSERT INTO links (title, url, is_visible) VALUES (:title, :url, 1)');
            $stmt->execute([':title' => $oldTitle, ':url' => $oldUrl]);
            flash('success', 'Tautan berhasil ditambahkan dan langsung tampil di halaman publik.');
            redirect('admin-links');
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE links SET is_visible = CASE WHEN is_visible = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Status tampil tautan berhasil diubah.');
        redirect('admin-links');
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM links WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Tautan berhasil dihapus.');
        redirect('admin-links');
    } elseif ($action === 'bulk_delete') {
        $ids = $_POST['ids'] ?? [];
        if (is_array($ids) && $ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare("DELETE FROM links WHERE id IN ($placeholders)");
            $stmt->execute(array_map('intval', $ids));
            flash('success', count($ids) . ' tautan berhasil dihapus.');
        } else {
            flash('error', 'Tidak ada tautan yang dipilih.');
        }
        redirect('admin-links');
    }
}

$flash = take_flash();
$links = db()->query('SELECT * FROM links ORDER BY created_at DESC, id DESC')->fetchAll();
$totalLinks = count($links);
$visibleLinks = 0;
foreach ($links as $link) {
    if ((int) $link['is_visible'] === 1) {
        $visibleLinks++;
    }
}
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files')->fetchColumn();
$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Tautan &middot; Tautan Penting</title>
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
                <p class="eyebrow">Area Admin &middot; Tautan</p>
                <h1>Kelola Tautan</h1>
                <p class="page-sub">Fokus mengatur daftar URL. Gunakan pencarian untuk menemukan tautan saat jumlahnya sudah banyak.</p>
            </div>
            <div class="stat-row stat-row-wrap">
                <div class="stat">
                    <span class="stat-value"><?= $totalLinks ?></span>
                    <span class="stat-label">Tautan</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $visibleLinks ?></span>
                    <span class="stat-label">Tampil</span>
                </div>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a class="admin-nav-link" href="admin">Dashboard</a>
            <a class="admin-nav-link is-active" href="admin-links" aria-current="page">Tautan <span class="nav-count"><?= $totalLinks ?></span></a>
            <a class="admin-nav-link" href="admin-files">Berkas <span class="nav-count"><?= $totalFiles ?></span></a>
            <a class="admin-nav-link" href="admin-notes">Catatan <span class="nav-count"><?= $totalNotes ?></span></a>
        </nav>

        <section class="content-section" id="tambah">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">1</span>
                    <div>
                        <h2>Tambah Tautan</h2>
                        <p>Isi judul yang mudah dikenali, lalu tempel alamat URL.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if ($linkErrors): ?>
                    <div class="alert alert-error" role="alert">
                        <ul class="alert-list">
                            <?php foreach ($linkErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="admin-links" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">

                    <div class="field">
                        <label for="title">Judul</label>
                        <input type="text" id="title" name="title" maxlength="120" value="<?= e($oldTitle) ?>" placeholder="Contoh: Portal Berita Kampus" required>
                    </div>

                    <div class="field">
                        <label for="url">URL</label>
                        <input type="text" id="url" name="url" maxlength="2048" value="<?= e($oldUrl) ?>" placeholder="https://contoh.com" required>
                        <span class="form-hint">Cukup tulis contoh.com &mdash; awalan https:// ditambahkan otomatis.</span>
                    </div>

                    <button type="submit" class="btn btn-primary">Tambah Tautan</button>
                </form>
            </section>
        </section>

        <section class="content-section" id="daftar">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">2</span>
                    <div>
                        <h2>Daftar Tautan</h2>
                        <p>Gunakan tombol <strong>Edit</strong> untuk memperbaiki, <strong>Sembunyikan</strong> agar tidak tampil, atau <strong>Hapus</strong> untuk membuang tautan.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if (!$links): ?>
                    <div class="empty-state empty-state-compact">
                        <h3>Belum ada tautan</h3>
                        <p>Tambahkan tautan pertama Anda melalui formulir Tambah Tautan di atas.</p>
                    </div>
                <?php else: ?>
                    <div class="search-bar" role="search" data-search>
                        <span class="search-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.4-3.4"></path>
                            </svg>
                        </span>
                        <input type="search" class="search-input" data-search-input placeholder="Cari judul atau URL tautan..." aria-label="Cari tautan" autocomplete="off" spellcheck="false">
                        <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 6l12 12"></path>
                                <path d="M18 6L6 18"></path>
                            </svg>
                        </button>
                        <span class="search-count" data-search-count aria-live="polite" hidden></span>
                    </div>
                    <p class="search-empty" data-search-empty hidden>Tidak ada tautan yang cocok. Coba kata kunci lain.</p>

                    <div class="bulk-toolbar" id="bulk-toolbar" hidden>
                        <div class="bulk-toolbar-info">
                            <span id="selected-count">0</span> tautan dipilih
                        </div>
                        <div class="bulk-toolbar-actions">
                            <button type="button" class="btn btn-ghost btn-sm" id="bulk-clear">Batal</button>
                            <button type="submit" form="bulk-form" class="btn btn-danger btn-sm" data-confirm="Hapus tautan terpilih secara permanen?">Hapus Terpilih</button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <form method="post" action="admin-links" id="bulk-form" class="bulk-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="bulk_delete">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="col-checkbox"><input type="checkbox" id="select-all" aria-label="Pilih semua"></th>
                                        <th>Judul</th>
                                        <th>URL</th>
                                        <th>Status</th>
                                        <th class="col-actions">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($links as $link): ?>
                                        <?php $isVisible = (int) $link['is_visible'] === 1; ?>
                                        <tr data-search-item data-search="<?= e($link['title'] . ' ' . $link['url']) ?>">
                                            <td data-label="Pilih" class="col-checkbox"><input type="checkbox" name="ids[]" value="<?= (int) $link['id'] ?>" class="row-checkbox" data-id="<?= (int) $link['id'] ?>"></td>
                                            <td data-label="Judul">
                                                <span class="cell-title"><?= e($link['title']) ?></span>
                                                <span class="cell-date"><?= e(format_date_id($link['created_at'], true)) ?></span>
                                            </td>
                                            <td data-label="URL">
                                                <a class="cell-url" href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($link['url']) ?>"><?= e($link['url']) ?></a>
                                            </td>
                                            <td data-label="Status">
                                                <?php if ($isVisible): ?>
                                                    <span class="badge badge-live">Tampil</span>
                                                <?php else: ?>
                                                    <span class="badge badge-off">Tersembunyi</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Aksi" class="col-actions">
                                                <div class="row-actions">
                                                    <a class="btn btn-sm btn-ghost" href="edit?id=<?= (int) $link['id'] ?>">Edit</a>
                                                    <form method="post" action="admin-links" class="inline-form">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="toggle">
                                                        <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
                                                        <button type="submit" class="btn btn-sm <?= $isVisible ? 'btn-warning' : 'btn-success' ?>">
                                                            <?= $isVisible ? 'Sembunyikan' : 'Tampilkan' ?>
                                                        </button>
                                                    </form>
                                                    <form method="post" action="admin-links" class="inline-form" data-confirm="Hapus tautan ini secara permanen?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
        </section>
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
