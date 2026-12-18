<?php
require __DIR__ . '/db.php';

if (is_admin()) {
    redirect('admin');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $usernameOk = hash_equals(ADMIN_USERNAME, $username);
    $passwordOk = password_verify($password, ADMIN_PASSWORD_HASH);

    if ($usernameOk && $passwordOk) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        flash('success', 'Selamat datang kembali, ' . ADMIN_USERNAME . '.');
        redirect('admin');
    }

    $error = 'Username atau password salah. Silakan coba lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin &middot; Tautan Penting</title>
    <link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
</head>
<body class="auth-body">
    <main class="auth-wrap">
        <section class="auth-card">
            <a class="brand auth-brand" href="./">
                <span class="brand-mark">TP</span>
                <span class="brand-text">Tautan Penting</span>
            </a>

            <h1>Masuk Admin</h1>
            <p class="auth-sub">Hanya admin yang dapat menambah dan mengelola tautan.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login" class="form-stack" autocomplete="off">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-with-action">
                        <input type="password" id="password" name="password" required>
                        <button type="button" class="input-action" data-toggle-password="password">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <a class="auth-back" href="./">&larr; Kembali ke halaman publik</a>
        </section>
    </main>

    <script src="<?= e(asset('assets/app.js')) ?>"></script>
</body>
</html>
