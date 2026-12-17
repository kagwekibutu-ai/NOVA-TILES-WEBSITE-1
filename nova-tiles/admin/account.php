<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'My Account';
$active_admin = 'account';

$admin = current_admin();
$errors = [];

$stmt = db()->prepare('SELECT * FROM admin_users WHERE id = ? LIMIT 1');
$stmt->execute([(int) $admin['id']]);
$account = $stmt->fetch();

if (!$account) {
    redirect('admin/logout.php');
}

$values = [
    'username' => (string) $account['username'],
    'email' => (string) ($account['email'] ?? ''),
    'full_name' => (string) ($account['full_name'] ?? ''),
];

if (is_post()) {
    require_csrf();

    $values['username'] = clean_input($_POST['username'] ?? '', 60);
    $values['email'] = trim((string) ($_POST['email'] ?? ''));
    $values['full_name'] = clean_input($_POST['full_name'] ?? '', 120);

    $current_password = (string) ($_POST['current_password'] ?? '');
    $new_password = (string) ($_POST['new_password'] ?? '');
    $confirm_password = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($values['username']) < 3) {
        $errors[] = 'The username must be at least 3 characters.';
    }

    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    $check = db()->prepare('SELECT COUNT(*) FROM admin_users WHERE username = ? AND id <> ?');
    $check->execute([$values['username'], (int) $account['id']]);
    if ((int) $check->fetchColumn() > 0) {
        $errors[] = 'That username is already in use.';
    }

    $wants_password_change = $current_password !== '' || $new_password !== '' || $confirm_password !== '';

    if ($wants_password_change) {
        if (!password_verify($current_password, (string) $account['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        }

        if (mb_strlen($new_password) < 10) {
            $errors[] = 'The new password must be at least 10 characters.';
        }

        if ($new_password !== $confirm_password) {
            $errors[] = 'The new password and confirmation do not match.';
        }
    }

    if ($errors === []) {
        try {
            if ($wants_password_change) {
                $update = db()->prepare('UPDATE admin_users SET username = ?, email = ?, full_name = ?, password_hash = ? WHERE id = ?');
                $update->execute([
                    $values['username'],
                    $values['email'] !== '' ? $values['email'] : null,
                    $values['full_name'] !== '' ? $values['full_name'] : null,
                    password_hash($new_password, PASSWORD_DEFAULT),
                    (int) $account['id'],
                ]);
                flash('success', 'Account and password updated.');
            } else {
                $update = db()->prepare('UPDATE admin_users SET username = ?, email = ?, full_name = ? WHERE id = ?');
                $update->execute([
                    $values['username'],
                    $values['email'] !== '' ? $values['email'] : null,
                    $values['full_name'] !== '' ? $values['full_name'] : null,
                    (int) $account['id'],
                ]);
                flash('success', 'Account details updated.');
            }

            redirect('admin/account.php');
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Account update failed: ' . $e->getMessage());
            $errors[] = 'Your account could not be updated. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Configuration</p>
        <h1>My Account</h1>
        <p>Update the administrator credentials used to sign in to this dashboard.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="admin-error">
        <?= icon('close') ?>
        <div>
            <strong>Please check the following:</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div class="two-col">
    <div>
        <form class="admin-form" method="post" action="<?= e(url('admin/account.php')) ?>">
            <?= csrf_field() ?>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Profile</h2>
                        <p>Your sign-in identity and contact details.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-field form-field--full">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?= e($values['username']) ?>" required minlength="3" maxlength="60" autocomplete="username">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="email">Email <span class="optional">optional</span></label>
                            <input type="email" id="email" name="email" value="<?= e($values['email']) ?>" maxlength="190" autocomplete="email">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="full_name">Full Name <span class="optional">optional</span></label>
                            <input type="text" id="full_name" name="full_name" value="<?= e($values['full_name']) ?>" maxlength="120" autocomplete="name">
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Change Password</h2>
                        <p>Leave these fields blank to keep your current password.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-field">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password">
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="10">
                            <p class="field-help">At least 10 characters.</p>
                        </div>

                        <div class="form-field">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="10">
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-body">
                    <div class="form-actions">
                        <button class="btn btn--gold" type="submit"><?= icon('check') ?> Save Account</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div>
        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Account Status</h2>
                    <p>Sign-in information for this administrator.</p>
                </div>
            </div>
            <div class="card-body">
                <dl class="detail-list">
                    <div><dt>Username</dt><dd><?= e((string) $account['username']) ?></dd></div>
                    <div><dt>Role</dt><dd>Administrator</dd></div>
                    <div><dt>Last Sign-in</dt><dd><?= e(format_datetime($account['last_login_at'] ?? null)) ?></dd></div>
                    <div><dt>Account Created</dt><dd><?= e(format_datetime($account['created_at'] ?? null)) ?></dd></div>
                </dl>

                <div class="setup-note mt-16">
                    <?= icon('shield') ?>
                    <div>
                        <strong>Keep your credentials private</strong>
                        Use a unique password and change the default sign-in details before the site goes live.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
