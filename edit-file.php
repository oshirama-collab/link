<?php
require __DIR__ . '/db.php';
require_admin();

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM files WHERE id = :id');
$stmt->execute([':id' => $id]);
$file = $stmt->fetch();

if (!$file) {
    flash('error', 'Berkas yang ingin diedit tidak ditemukan.');
    redirect('admin-files');
}

$errors = [];
$title = $file['title'];
$isVisible = (int) $file['is_visible'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $title = trim((string) ($_POST['title'] ?? ''));
    $isVisible = isset($_POST['is_visible']);

    if ($title === '') {
        $errors[] = 'Judul aplikasi wajib diisi.';
    } elseif (mb_strlen($title) > 120) {
        $errors[] = 'Judul aplikasi maksimal 120 karakter.';
    }

    if (!$errors) {
        $update = db()->prepare('UPDATE files SET title = :title, is_visible = :is_visible WHERE id = :id');
        $update->execute([
            ':title' => $title,
            ':is_visible' => $isVisible ? 1 : 0,
            ':id' => $id,
        ]);

        flash('success', 'Judul aplikasi berhasil diperbarui.');
        redirect('admin-files');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Berkas &middot; Tautan Penting</title>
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
                <a class="btn btn-ghost btn-sm" href="admin-files">Kembali ke Daftar Berkas</a>
                <a class="btn btn-ghost btn-sm" href="./" target="_blank" rel="noopener">Lihat Halaman Publik</a>
            </div>
        </div>
    </header>

    <main class="container page">
        <section class="page-head">
            <div>
                <p class="eyebrow">Edit Berkas</p>
                <h1>Perbaiki Judul Aplikasi</h1>
                <p class="page-sub">Ubah judul agar pengunjung mudah mengenali isi unduhan. Berkas tidak perlu diunggah ulang.</p>
            </div>
        </section>

        <?php if ($errors): ?>
            <div class="alert alert-error" role="alert">
                <ul class="alert-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="panel panel-form">
            <div class="panel-head">
                <h2>Detail Berkas</h2>
                <p>Perubahan judul langsung terlihat di halaman publik.</p>
            </div>

            <div class="file-summary">
                <span class="file-ext"><?= e(file_extension($file['original_name'])) ?></span>
                <div class="file-summary-text">
                    <strong><?= e($file['original_name']) ?></strong>
                    <span><?= e(format_file_size((int) $file['size'])) ?> &middot; Diunggah <?= e(format_date_id($file['created_at'], true)) ?></span>
                </div>
            </div>

            <form method="post" action="edit-file" class="edit-form" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">

                <div class="field">
                    <label for="title">Judul Aplikasi</label>
                    <input type="text" id="title" name="title" maxlength="120" value="<?= e($title) ?>" placeholder="Contoh: Aplikasi Pendaftaran Siswa v2.0" required autofocus>
                    <span class="form-hint">Judul ini yang akan dilihat pengunjung di halaman unduhan.</span>
                </div>

                <label class="check-field">
                    <input type="checkbox" name="is_visible" value="1" <?= $isVisible ? 'checked' : '' ?>>
                    <span>Tampilkan berkas ini di halaman publik</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-ghost" href="download?id=<?= (int) $file['id'] ?>" target="_blank" rel="noopener">Unduh Berkas</a>
                    <a class="btn btn-ghost" href="admin-files">Batal</a>
                </div>
            </form>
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
