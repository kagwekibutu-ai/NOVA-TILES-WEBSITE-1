<?php
require_once dirname(__DIR__) . '/includes/init.php';

if (current_admin() !== null) {
    redirect('admin/index.php');
}

$error = '';
$username = '';

if (is_post()) {
    $username = clean_input($_POST['username'] ?? '', 60);
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } else {
        $attempts = $_SESSION['login_attempts'] ?? [];
        $attempts = is_array($attempts) ? array_filter($attempts, static fn ($time): bool => is_int($time) && $time > time() - 600) : [];

        if (count($attempts) >= 6) {
            $error = 'Too many sign-in attempts. Please wait a few minutes before trying again.';
        } elseif ($username === '' || $password === '') {
            $error = 'Please enter your username and password.';
        } else {
            try {
                $stmt = db()->prepare('SELECT * FROM admin_users WHERE username = ? LIMIT 1');
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, (string) $user['password_hash'])) {
                    unset($_SESSION['login_attempts']);

                    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                        $rehash = db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
                        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
                    }

                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $user['id'];

                    $update = db()->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?');
                    $update->execute([(int) $user['id']]);

                    flash('success', 'Welcome back, ' . $user['username'] . '.');
                    redirect('admin/index.php');
                }

                $error = 'The username or password is incorrect.';
            } catch (Throwable $e) {
                error_log('[NOVA TILES] Admin login failed: ' . $e->getMessage());
                $error = 'We could not sign you in just now. Please try again.';
            }

            $attempts[] = time();
        }

        $_SESSION['login_attempts'] = array_values($attempts);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — NOVA TILES</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#C48A5A">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<main class="login-page">
    <section class="login-visual">
        <img src="<?= e(url('assets/images/hero-interior.jpg')) ?>" alt="" aria-hidden="true">
        <a class="login-visual__brand" href="<?= e(url('index.php')) ?>">
            <?= logo_svg(true, 44) ?>
            <span class="brand-text">
                <span class="brand-name">NOVA</span>
                <span class="brand-sub">TILES</span>
            </span>
        </a>
        <div class="login-visual__copy">
            <p class="admin-head__eyebrow" style="color:var(--gold-light);">Store Administration</p>
            <h2>Manage the collection behind NOVA TILES.</h2>
            <p>Update products, respond to orders and keep the storefront details current — all in one place.</p>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <h1>Welcome back.</h1>
            <p class="login-sub">Sign in to manage products, orders and enquiries.</p>

            <?php if ($error !== ''): ?>
                <div class="admin-error login-error">
                    <?= icon('lock') ?>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form class="admin-form" method="post" action="<?= e(url('admin/login.php')) ?>">
                <?= csrf_field() ?>
                <div class="form-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>" required autocomplete="username" maxlength="60" autofocus>
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <div class="form-actions">
                    <button class="btn btn--gold btn--block" type="submit"><?= icon('lock') ?> Sign In</button>
                </div>
            </form>

            <a class="login-back" href="<?= e(url('index.php')) ?>"><?= icon('arrow-right') ?> Back to website</a>

            <p class="login-note">
                Access is restricted to authorised NOVA TILES staff. If you have forgotten your password,
                ask a site administrator to reset it directly in the database.
            </p>
        </div>
    </section>
</main>
</body>
</html>
