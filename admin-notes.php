<?php
require __DIR__ . '/db.php';
require_admin();

$noteErrors = [];
$oldTitle = '';
$oldContent = '';
$oldIsPublic = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add') {
        $input = validate_note_input($_POST);
        $oldTitle = $input['title'];
        $oldContent = $input['content'];
        $oldIsPublic = $input['is_public'];
        $noteErrors = $input['errors'];

        if (!$noteErrors) {
            $stmt = db()->prepare(
                'INSERT INTO notes (title, content, is_public) VALUES (:title, :content, :is_public)'
            );
            $stmt->execute([
                ':title' => $oldTitle,
                ':content' => $oldContent,
                ':is_public' => $oldIsPublic ? 1 : 0,
            ]);
            flash('success', $oldIsPublic
                ? 'Catatan berhasil disimpan dan tampil di halaman publik.'
                : 'Catatan berhasil disimpan dan hanya dapat dilihat admin.');
            redirect('admin-notes');
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE notes SET is_public = CASE WHEN is_public = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Status akses catatan berhasil diubah.');
        redirect('admin-notes');
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM notes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Catatan berhasil dihapus.');
        redirect('admin-notes');
    } elseif ($action === 'bulk_delete') {
        $ids = $_POST['ids'] ?? [];
        if (is_array($ids) && $ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare("DELETE FROM notes WHERE id IN ($placeholders)");
            $stmt->execute(array_map('intval', $ids));
            flash('success', count($ids) . ' catatan berhasil dihapus.');
        } else {
            flash('error', 'Tidak ada catatan yang dipilih.');
        }
        redirect('admin-notes');
    }
}

$flash = take_flash();
$notes = db()->query('SELECT * FROM notes ORDER BY created_at DESC, id DESC')->fetchAll();
$totalNotes = count($notes);
$publicNotes = 0;
foreach ($notes as $note) {
    if ((int) $note['is_public'] === 1) {
        $publicNotes++;
    }
}
$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links')->fetchColumn();
$totalFiles = (int) db()->query('SELECT COUNT(*) FROM files')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Catatan &middot; Tautan Penting</title>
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
                <p class="eyebrow">Area Admin &middot; Catatan</p>
                <h1>Kelola Catatan</h1>
                <p class="page-sub">Simpan catatan dengan judul dan isi. Atur setiap catatan agar bisa dilihat publik atau hanya admin saja.</p>
            </div>
            <div class="stat-row stat-row-wrap">
                <div class="stat">
                    <span class="stat-value"><?= $totalNotes ?></span>
                    <span class="stat-label">Catatan</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $publicNotes ?></span>
                    <span class="stat-label">Publik</span>
                </div>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a class="admin-nav-link" href="admin">Dashboard</a>
            <a class="admin-nav-link" href="admin-links">Tautan <span class="nav-count"><?= $totalLinks ?></span></a>
            <a class="admin-nav-link" href="admin-files">Berkas <span class="nav-count"><?= $totalFiles ?></span></a>
            <a class="admin-nav-link is-active" href="admin-notes" aria-current="page">Catatan <span class="nav-count"><?= $totalNotes ?></span></a>
        </nav>

        <section class="content-section" id="tambah">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">1</span>
                    <div>
                        <h2>Simpan Catatan</h2>
                        <p>Isi judul dan isi catatan. Centang opsi publik jika ingin catatan dilihat pengunjung.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if ($noteErrors): ?>
                    <div class="alert alert-error" role="alert">
                        <ul class="alert-list">
                            <?php foreach ($noteErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="admin-notes" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">

                    <div class="field">
                        <label for="title">Judul Catatan</label>
                        <input type="text" id="title" name="title" maxlength="120" value="<?= e($oldTitle) ?>" placeholder="Contoh: Jadwal Maintenance Server" required>
                    </div>

                    <div class="field">
                        <label for="content">Isi Catatan</label>
                        <textarea id="content" name="content" maxlength="20000" rows="8" placeholder="Tulis isi catatan di sini..." required><?= e($oldContent) ?></textarea>
                        <span class="form-hint">Maksimal 20.000 karakter. Baris baru akan dipertahankan saat ditampilkan.</span>
                    </div>

                    <label class="check-field">
                        <input type="checkbox" name="is_public" value="1" <?= $oldIsPublic ? 'checked' : '' ?>>
                        <span>Publik &mdash; tampilkan catatan ini di halaman publik (tanpa centang: hanya admin yang bisa melihat)</span>
                    </label>

                    <button type="submit" class="btn btn-primary">Simpan Catatan</button>
                </form>
            </section>
        </section>

        <section class="content-section" id="daftar">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">2</span>
                    <div>
                        <h2>Daftar Catatan</h2>
                        <p>Catatan <strong>Publik</strong> bisa dilihat semua pengunjung. Catatan <strong>Khusus Admin</strong> hanya terlihat di area admin.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if (!$notes): ?>
                    <div class="empty-state empty-state-compact">
                        <h3>Belum ada catatan</h3>
                        <p>Simpan catatan pertama Anda melalui formulir Simpan Catatan di atas.</p>
                    </div>
                <?php else: ?>
                    <div class="search-bar" role="search" data-search>
                        <span class="search-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.4-3.4"></path>
                            </svg>
                        </span>
                        <input type="search" class="search-input" data-search-input placeholder="Cari judul atau isi catatan..." aria-label="Cari catatan" autocomplete="off" spellcheck="false">
                        <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 6l12 12"></path>
                                <path d="M18 6L6 18"></path>
                            </svg>
                        </button>
                        <span class="search-count" data-search-count aria-live="polite" hidden></span>
                    </div>
                    <p class="search-empty" data-search-empty hidden>Tidak ada catatan yang cocok. Coba kata kunci lain.</p>

                    <div class="bulk-toolbar" id="bulk-toolbar" hidden>
                        <div class="bulk-toolbar-info">
                            <span id="selected-count">0</span> catatan dipilih
                        </div>
                        <div class="bulk-toolbar-actions">
                            <button type="button" class="btn btn-ghost btn-sm" id="bulk-clear">Batal</button>
                            <button type="submit" form="bulk-form" class="btn btn-danger btn-sm" data-confirm="Hapus catatan terpilih secara permanen?">Hapus Terpilih</button>
                        </div>
                    </div>

                    <form method="post" action="admin-notes" id="bulk-form" class="bulk-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="bulk_delete">
                    </form>

                    <div class="table-wrap">
                        <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="col-checkbox"><input type="checkbox" id="select-all" aria-label="Pilih semua"></th>
                                        <th>Judul</th>
                                        <th>Isi</th>
                                        <th>Akses</th>
                                        <th class="col-actions">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notes as $note): ?>
                                        <?php $isPublicNote = (int) $note['is_public'] === 1; ?>
                                        <tr data-search-item data-search="<?= e($note['title'] . ' ' . $note['content']) ?>">
                                            <td data-label="Pilih" class="col-checkbox"><input type="checkbox" form="bulk-form" name="ids[]" value="<?= (int) $note['id'] ?>" class="row-checkbox" data-id="<?= (int) $note['id'] ?>"></td>
                                            <td data-label="Judul">
                                                <span class="cell-title"><?= e($note['title']) ?></span>
                                                <span class="cell-date"><?= e(format_date_id($note['created_at'], true)) ?></span>
                                            </td>
                                            <td data-label="Isi">
                                                <span class="cell-note"><?= e($note['content']) ?></span>
                                            </td>
                                            <td data-label="Akses">
                                                <?php if ($isPublicNote): ?>
                                                    <span class="badge badge-live">Publik</span>
                                                <?php else: ?>
                                                    <span class="badge badge-off">Khusus Admin</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Aksi" class="col-actions">
                                                <div class="row-actions">
                                                    <button type="button" class="btn btn-sm btn-ghost" data-copy="<?= e($note['content']) ?>">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <rect x="9" y="9" width="12" height="12" rx="2"></rect>
                                                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                        </svg>
                                                        <span data-copy-label>Salin</span>
                                                    </button>
                                                    <a class="btn btn-sm btn-ghost" href="catatan-view?id=<?= (int) $note['id'] ?>">Lihat</a>
                                                    <a class="btn btn-sm btn-ghost" href="edit-note?id=<?= (int) $note['id'] ?>">Edit</a>
                                                    <form method="post" action="admin-notes" class="inline-form">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="toggle">
                                                        <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                                                        <button type="submit" class="btn btn-sm <?= $isPublicNote ? 'btn-warning' : 'btn-success' ?>">
                                                            <?= $isPublicNote ? 'Jadikan Admin' : 'Jadikan Publik' ?>
                                                        </button>
                                                    </form>
                                                    <form method="post" action="admin-notes" class="inline-form" data-confirm="Hapus catatan ini secara permanen?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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
