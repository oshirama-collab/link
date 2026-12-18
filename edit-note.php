<?php
require __DIR__ . '/db.php';
require_admin();

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM notes WHERE id = :id');
$stmt->execute([':id' => $id]);
$note = $stmt->fetch();

if (!$note) {
    flash('error', 'Catatan yang ingin diedit tidak ditemukan.');
    redirect('admin-notes');
}

$errors = [];
$title = $note['title'];
$content = $note['content'];
$isPublic = (int) $note['is_public'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $input = validate_note_input($_POST);
    $title = $input['title'];
    $content = $input['content'];
    $isPublic = $input['is_public'];
    $errors = $input['errors'];

    if (!$errors) {
        $update = db()->prepare(
            "UPDATE notes SET title = :title, content = :content, is_public = :is_public, updated_at = datetime('now', 'localtime') WHERE id = :id"
        );
        $update->execute([
            ':title' => $title,
            ':content' => $content,
            ':is_public' => $isPublic ? 1 : 0,
            ':id' => $id,
        ]);

        flash('success', 'Perubahan catatan berhasil disimpan.');
        redirect('admin-notes');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Catatan &middot; Tautan Penting</title>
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
                <a class="btn btn-ghost btn-sm" href="admin-notes">Kembali ke Daftar Catatan</a>
                <a class="btn btn-ghost btn-sm" href="./" target="_blank" rel="noopener">Lihat Halaman Publik</a>
            </div>
        </div>
    </header>

    <main class="container page">
        <section class="page-head">
            <div>
                <p class="eyebrow">Edit Catatan</p>
                <h1>Perbaiki Catatan</h1>
                <p class="page-sub">Perbarui judul, isi, atau atur ulang akses catatan antara publik dan khusus admin.</p>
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
                <h2>Detail Catatan</h2>
                <p>Dibuat <?= e(format_date_id($note['created_at'], true)) ?><?= $note['updated_at'] ? ' &middot; Diperbarui ' . e(format_date_id($note['updated_at'], true)) : '' ?>.</p>
            </div>

            <form method="post" action="edit-note" class="edit-form" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">

                <div class="field">
                    <label for="title">Judul Catatan</label>
                    <input type="text" id="title" name="title" maxlength="120" value="<?= e($title) ?>" required autofocus>
                </div>

                <div class="field">
                    <label for="content">Isi Catatan</label>
                    <textarea id="content" name="content" maxlength="20000" rows="10" required><?= e($content) ?></textarea>
                </div>

                <label class="check-field">
                    <input type="checkbox" name="is_public" value="1" <?= $isPublic ? 'checked' : '' ?>>
                    <span>Publik &mdash; tampilkan catatan ini di halaman publik (tanpa centang: hanya admin yang bisa melihat)</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-ghost" href="admin-notes">Batal</a>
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
