<?php
require __DIR__ . '/db.php';
require_admin();

$uploadErrors = [];
$oldFileTitle = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_file') {
        $oldFileTitle = trim((string) ($_POST['file_title'] ?? ''));
        $upload = $_FILES['file'] ?? null;

        if ($oldFileTitle === '') {
            $uploadErrors[] = 'Judul aplikasi wajib diisi.';
        } elseif (mb_strlen($oldFileTitle) > 120) {
            $uploadErrors[] = 'Judul aplikasi maksimal 120 karakter.';
        }

        if (!$upload || !isset($upload['error'])) {
            $uploadErrors[] = 'Pilih berkas yang ingin diunggah.';
        } elseif ((int) $upload['error'] === UPLOAD_ERR_NO_FILE) {
            $uploadErrors[] = 'Pilih berkas yang ingin diunggah.';
        } elseif ((int) $upload['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors[] = upload_error_message((int) $upload['error']);
        } elseif ((int) $upload['size'] <= 0) {
            $uploadErrors[] = 'Berkas kosong atau tidak valid.';
        } elseif ((int) $upload['size'] > MAX_UPLOAD_BYTES) {
            $uploadErrors[] = 'Ukuran berkas melebihi batas maksimal 200 MB.';
        }

        if (!$uploadErrors) {
            $originalName = basename((string) $upload['name']);
            $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?: 'berkas';
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $blockedExtensions = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'cgi', 'pl', 'asp', 'aspx', 'jsp', 'jspx', 'sh'];

            if (in_array($extension, $blockedExtensions, true)) {
                $uploadErrors[] = 'Jenis berkas ini tidak diizinkan untuk diunggah.';
            } else {
                if (!is_dir(FILES_DIR)) {
                    mkdir(FILES_DIR, 0775, true);
                }

                $storedName = bin2hex(random_bytes(16));
                $targetPath = FILES_DIR . DIRECTORY_SEPARATOR . $storedName;

                if (!move_uploaded_file((string) $upload['tmp_name'], $targetPath)) {
                    $uploadErrors[] = 'Berkas gagal disimpan di server. Silakan coba lagi.';
                } else {
                    $title = $oldFileTitle;

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($targetPath) ?: 'application/octet-stream';
                    $size = (int) filesize($targetPath);

                    $stmt = db()->prepare(
                        'INSERT INTO files (title, original_name, stored_name, mime_type, size, is_visible)
                         VALUES (:title, :original_name, :stored_name, :mime_type, :size, 1)'
                    );
                    $stmt->execute([
                        ':title' => $title,
                        ':original_name' => $originalName,
                        ':stored_name' => $storedName,
                        ':mime_type' => $mimeType,
                        ':size' => $size,
                    ]);

                    flash('success', 'Aplikasi/berkas berhasil diunggah dan siap diunduh pengunjung.');
                    redirect('admin-files');
                }
            }
        }
    } elseif ($action === 'toggle_file') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE files SET is_visible = CASE WHEN is_visible = 1 THEN 0 ELSE 1 END WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Status tampil berkas berhasil diubah.');
        redirect('admin-files');
    } elseif ($action === 'delete_file') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT stored_name FROM files WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $file = $stmt->fetch();

        if ($file) {
            $stmt = db()->prepare('DELETE FROM files WHERE id = :id');
            $stmt->execute([':id' => $id]);

            $path = FILES_DIR . DIRECTORY_SEPARATOR . basename((string) $file['stored_name']);
            if (is_file($path)) {
                @unlink($path);
            }

            flash('success', 'Berkas berhasil dihapus.');
        } else {
            flash('error', 'Berkas tidak ditemukan.');
        }

        redirect('admin-files');
    } elseif ($action === 'bulk_delete_files') {
        $ids = $_POST['ids'] ?? [];
        if (is_array($ids) && $ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare("SELECT stored_name FROM files WHERE id IN ($placeholders)");
            $stmt->execute(array_map('intval', $ids));
            $filesToDelete = $stmt->fetchAll();

            $stmt = db()->prepare("DELETE FROM files WHERE id IN ($placeholders)");
            $stmt->execute(array_map('intval', $ids));

            foreach ($filesToDelete as $file) {
                $path = FILES_DIR . DIRECTORY_SEPARATOR . basename((string) $file['stored_name']);
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            flash('success', count($ids) . ' berkas berhasil dihapus.');
        } else {
            flash('error', 'Tidak ada berkas yang dipilih.');
        }
        redirect('admin-files');
    }
}

$flash = take_flash();
$files = db()->query('SELECT * FROM files ORDER BY created_at DESC, id DESC')->fetchAll();
$totalFiles = count($files);
$visibleFiles = 0;
foreach ($files as $file) {
    if ((int) $file['is_visible'] === 1) {
        $visibleFiles++;
    }
}
$totalLinks = (int) db()->query('SELECT COUNT(*) FROM links')->fetchColumn();
$totalNotes = (int) db()->query('SELECT COUNT(*) FROM notes')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Berkas &middot; Tautan Penting</title>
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
                <p class="eyebrow">Area Admin &middot; Berkas</p>
                <h1>Kelola Berkas</h1>
                <p class="page-sub">Fokus mengunggah dan mengatur aplikasi atau dokumen. Gunakan pencarian untuk menemukan berkas dengan cepat.</p>
            </div>
            <div class="stat-row stat-row-wrap">
                <div class="stat">
                    <span class="stat-value"><?= $totalFiles ?></span>
                    <span class="stat-label">Berkas</span>
                </div>
                <div class="stat stat-live">
                    <span class="stat-value"><?= $visibleFiles ?></span>
                    <span class="stat-label">Tampil</span>
                </div>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a class="admin-nav-link" href="admin">Dashboard</a>
            <a class="admin-nav-link" href="admin-links">Tautan <span class="nav-count"><?= $totalLinks ?></span></a>
            <a class="admin-nav-link is-active" href="admin-files" aria-current="page">Berkas <span class="nav-count"><?= $totalFiles ?></span></a>
            <a class="admin-nav-link" href="admin-notes">Catatan <span class="nav-count"><?= $totalNotes ?></span></a>
        </nav>

        <section class="content-section" id="upload">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">1</span>
                    <div>
                        <h2>Upload Berkas / Aplikasi</h2>
                        <p>Unggah aplikasi atau berkas, lalu beri judul yang jelas agar pengunjung mudah mengenalinya.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if ($uploadErrors): ?>
                    <div class="alert alert-error" role="alert">
                        <ul class="alert-list">
                            <?php foreach ($uploadErrors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="admin-files" enctype="multipart/form-data" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload_file">

                    <div class="field">
                        <label for="file_title">Judul Aplikasi</label>
                        <input type="text" id="file_title" name="file_title" maxlength="120" value="<?= e($oldFileTitle) ?>" placeholder="Contoh: Aplikasi Pendaftaran Siswa v2.0" required>
                        <span class="form-hint">Judul ini yang akan dilihat pengunjung di halaman unduhan.</span>
                    </div>

                    <div class="field">
                        <label for="file">Pilih Berkas</label>
                        <input class="file-input" type="file" id="file" name="file" required>
                        <span class="form-hint">Maksimal 200 MB. Bisa berupa PDF, gambar, ZIP, dokumen, aplikasi, dan sejenisnya.</span>
                    </div>

                    <button type="submit" class="btn btn-primary">Upload Aplikasi/Berkas</button>
                </form>
            </section>
        </section>

        <section class="content-section" id="daftar">
            <div class="section-title">
                <div class="section-title-main">
                    <span class="step-badge">2</span>
                    <div>
                        <h2>Daftar Berkas</h2>
                        <p>Berkas yang berstatus tampil bisa diunduh pengunjung. Gunakan <strong>Edit</strong>, <strong>Sembunyikan</strong>, atau <strong>Hapus</strong> sesuai kebutuhan.</p>
                    </div>
                </div>
            </div>

            <section class="panel">
                <?php if (!$files): ?>
                    <div class="empty-state empty-state-compact">
                        <h3>Belum ada berkas</h3>
                        <p>Unggah aplikasi atau berkas pertama Anda melalui formulir Upload Berkas / Aplikasi di atas.</p>
                    </div>
                <?php else: ?>
                    <div class="search-bar" role="search" data-search>
                        <span class="search-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.4-3.4"></path>
                            </svg>
                        </span>
                        <input type="search" class="search-input" data-search-input placeholder="Cari judul atau nama berkas..." aria-label="Cari berkas atau aplikasi" autocomplete="off" spellcheck="false">
                        <button type="button" class="search-clear" data-search-clear aria-label="Bersihkan pencarian" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 6l12 12"></path>
                                <path d="M18 6L6 18"></path>
                            </svg>
                        </button>
                        <span class="search-count" data-search-count aria-live="polite" hidden></span>
                    </div>
                    <p class="search-empty" data-search-empty hidden>Tidak ada berkas yang cocok. Coba kata kunci lain.</p>

                    <div class="bulk-toolbar" id="bulk-toolbar" hidden>
                        <div class="bulk-toolbar-info">
                            <span id="selected-count">0</span> berkas dipilih
                        </div>
                        <div class="bulk-toolbar-actions">
                            <button type="button" class="btn btn-ghost btn-sm" id="bulk-clear">Batal</button>
                            <button type="submit" form="bulk-form" class="btn btn-danger btn-sm" data-confirm="Hapus berkas terpilih secara permanen?">Hapus Terpilih</button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <form method="post" action="admin-files" id="bulk-form" class="bulk-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="bulk_delete_files">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="col-checkbox"><input type="checkbox" id="select-all" aria-label="Pilih semua"></th>
                                        <th>Judul</th>
                                        <th>Berkas</th>
                                        <th>Ukuran</th>
                                        <th>Status</th>
                                        <th class="col-actions">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                        <?php $isFileVisible = (int) $file['is_visible'] === 1; ?>
                                        <tr data-search-item data-search="<?= e($file['title'] . ' ' . $file['original_name'] . ' ' . file_extension($file['original_name'])) ?>">
                                            <td data-label="Pilih" class="col-checkbox"><input type="checkbox" name="ids[]" value="<?= (int) $file['id'] ?>" class="row-checkbox" data-id="<?= (int) $file['id'] ?>"></td>
                                            <td data-label="Judul">
                                                <span class="cell-title"><?= e($file['title']) ?></span>
                                                <span class="cell-date"><?= e(format_date_id($file['created_at'], true)) ?></span>
                                            </td>
                                            <td data-label="Berkas">
                                                <span class="file-ext"><?= e(file_extension($file['original_name'])) ?></span>
                                                <span class="cell-file-name" title="<?= e($file['original_name']) ?>"><?= e($file['original_name']) ?></span>
                                            </td>
                                            <td data-label="Ukuran" class="cell-size"><?= e(format_file_size((int) $file['size'])) ?></td>
                                            <td data-label="Status">
                                                <?php if ($isFileVisible): ?>
                                                    <span class="badge badge-live">Tampil</span>
                                                <?php else: ?>
                                                    <span class="badge badge-off">Tersembunyi</span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Aksi" class="col-actions">
                                                <div class="row-actions">
                                                    <a class="btn btn-sm btn-ghost" href="edit-file?id=<?= (int) $file['id'] ?>">Edit</a>
                                                    <a class="btn btn-sm btn-ghost" href="download?id=<?= (int) $file['id'] ?>" target="_blank" rel="noopener">Unduh</a>
                                                    <form method="post" action="admin-files" class="inline-form">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="toggle_file">
                                                        <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
                                                        <button type="submit" class="btn btn-sm <?= $isFileVisible ? 'btn-warning' : 'btn-success' ?>">
                                                            <?= $isFileVisible ? 'Sembunyikan' : 'Tampilkan' ?>
                                                        </button>
                                                    </form>
                                                    <form method="post" action="admin-files" class="inline-form" data-confirm="Hapus berkas ini secara permanen?">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_file">
                                                        <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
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
