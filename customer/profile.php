<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$errors = [];
$activeForm = '';

if (request_method('POST')) {
    verify_csrf();
    $activeForm = post_string('action');

    if ($activeForm === 'profile') {
        $name = post_string('name');
        $phone = post_string('phone');
        $email = strtolower(post_string('email'));

        if ($name === '') $errors[] = 'Name is required.';
        if ($message = validate_email_value($email)) $errors[] = $message;
        if (fetch_one('SELECT id FROM users WHERE email=? AND id<>?', [$email, $uid])) {
            $errors[] = 'Email is already in use.';
        }

        if (!$errors) {
            query('UPDATE users SET name=?,email=?,phone=? WHERE id=?', [$name, $email, $phone ?: null, $uid]);
            flash('success', 'Profile updated.');
            redirect('customer/profile.php');
        }
    } elseif ($activeForm === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirmation'] ?? '');
        $row = fetch_one('SELECT password FROM users WHERE id=?', [$uid]);

        if (!$row || !password_verify($current, $row['password'])) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8) $errors[] = 'New password must contain at least 8 characters.';
        if ($new !== $confirm) $errors[] = 'New passwords do not match.';

        if (!$errors) {
            query('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.');
            redirect('customer/profile.php');
        }
    }
}

$account = fetch_one('SELECT * FROM users WHERE id=?', [$uid]);
$profileName = $activeForm === 'profile' ? post_string('name') : (string)$account['name'];
$profileEmail = $activeForm === 'profile' ? post_string('email') : (string)$account['email'];
$profilePhone = $activeForm === 'profile' ? post_string('phone') : (string)($account['phone'] ?? '');

$pageTitle = 'Profile and Security | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <nav aria-label="Breadcrumb" class="mb-2">
        <ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('customer/dashboard.php')) ?>">Dashboard</a></li><li class="breadcrumb-item active" aria-current="page">Profile &amp; security</li></ol>
    </nav>
    <div class="page-heading mb-4">
        <div><span class="section-kicker text-dark border bg-white"><i class="bi bi-person-gear" aria-hidden="true"></i> Account settings</span><h1 class="section-title mt-2 mb-1">Profile and security</h1><p class="text-secondary mb-0">Keep your contact details accurate and protect your account with a strong password.</p></div>
    </div>

    <?php if ($errors): ?>
    <div class="alert alert-danger error-summary" role="alert" tabindex="-1">
        <strong>We could not save your changes.</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <form method="post" class="form-card h-100" data-submit-once>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="d-flex align-items-center gap-3 mb-4"><span class="feature-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span><div><h2 class="h4 fw-bold mb-1">Profile details</h2><p class="small text-secondary mb-0">Used for bookings and workshop contact.</p></div></div>

                <div class="mb-3">
                    <label class="form-label" for="name">Full name <?= required_mark() ?></label>
                    <input id="name" name="name" class="form-control" autocomplete="name" maxlength="150" value="<?= e($profileName) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email address <?= required_mark() ?></label>
                    <input id="email" type="email" name="email" class="form-control" autocomplete="email" maxlength="190" value="<?= e($profileEmail) ?>" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="phone">Phone number</label>
                    <input id="phone" type="tel" name="phone" class="form-control" autocomplete="tel" inputmode="tel" maxlength="30" value="<?= e($profilePhone) ?>" placeholder="e.g. 012-345 6789">
                </div>
                <button class="btn btn-brand rounded-pill px-4" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Update profile</button>
            </form>
        </div>

        <div class="col-lg-6">
            <form method="post" class="form-card h-100" data-submit-once>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="d-flex align-items-center gap-3 mb-4"><span class="feature-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span><div><h2 class="h4 fw-bold mb-1">Change password</h2><p class="small text-secondary mb-0">Use at least eight characters and avoid reused passwords.</p></div></div>

                <?php foreach ([
                    ['current_password', 'Current password', 'current-password'],
                    ['new_password', 'New password', 'new-password'],
                    ['new_password_confirmation', 'Confirm new password', 'new-password'],
                ] as [$field, $label, $autocomplete]): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= e($field) ?>"><?= e($label) ?> <?= required_mark() ?></label>
                    <div class="input-group">
                        <input id="<?= e($field) ?>" type="password" name="<?= e($field) ?>" class="form-control" autocomplete="<?= e($autocomplete) ?>" minlength="8" required>
                        <button class="btn btn-outline-secondary btn-icon" type="button" data-password-toggle="<?= e($field) ?>" aria-label="Show <?= strtolower(e($label)) ?>"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>
                <button class="btn btn-outline-brand rounded-pill px-4 mt-1" type="submit"><i class="bi bi-key" aria-hidden="true"></i> Change password</button>
            </form>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
