<?php
require __DIR__ . '/db.php';
require_admin();

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM links WHERE id = :id');
$stmt->execute([':id' => $id]);
$link = $stmt->fetch();

if (!$link) {
    flash('error', 'Tautan yang ingin diedit tidak ditemukan.');
    redirect('admin-links');
}

$errors = [];
$title = $link['title'];
$url = $link['url'];
$isVisible = (int) $link['is_visible'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $input = validate_link_input($_POST);
    $title = $input['title'];
    $url = $input['url'];
    $errors = $input['errors'];
    $isVisible = isset($_POST['is_visible']);

    if (!$errors) {
        $update = db()->prepare('UPDATE links SET title = :title, url = :url, is_visible = :is_visible WHERE id = :id');
        $update->execute([
            ':title' => $title,
            ':url' => $url,
            ':is_visible' => $isVisible ? 1 : 0,
            ':id' => $id,
        ]);

        flash('success', 'Perubahan tautan berhasil disimpan.');
        redirect('admin-links');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tautan &middot; Tautan Penting</title>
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
                <a class="btn btn-ghost btn-sm" href="admin-links">Kembali ke Daftar Tautan</a>
                <a class="btn btn-ghost btn-sm" href="./" target="_blank" rel="noopener">Lihat Halaman Publik</a>
            </div>
        </div>
    </header>

    <main class="container page">
        <section class="page-head">
            <div>
                <p class="eyebrow">Edit Tautan</p>
                <h1>Perbaiki Tautan</h1>
                <p class="page-sub">Perbarui judul atau URL jika ada kesalahan ketik, lalu simpan perubahan.</p>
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
                <h2>Detail Tautan</h2>
                <p>Ditambahkan <?= e(format_date_id($link['created_at'], true)) ?>.</p>
            </div>

            <form method="post" action="edit" class="edit-form" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">

                <div class="field">
                    <label for="title">Judul</label>
                    <input type="text" id="title" name="title" maxlength="120" value="<?= e($title) ?>" required autofocus>
                </div>

                <div class="field">
                    <label for="url">URL</label>
                    <input type="text" id="url" name="url" maxlength="2048" value="<?= e($url) ?>" required>
                </div>

                <label class="check-field">
                    <input type="checkbox" name="is_visible" value="1" <?= $isVisible ? 'checked' : '' ?>>
                    <span>Tampilkan tautan ini di halaman publik</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-ghost" href="admin-links">Batal</a>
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
