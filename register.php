<?php
require __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect(role_home_path());

$errors = [];
if (request_method('POST')) {
    verify_csrf();
    $data = [
        'name' => post_string('name'),
        'email' => strtolower(post_string('email')),
        'phone' => post_string('phone'),
        'password' => (string)($_POST['password'] ?? ''),
        'password_confirmation' => (string)($_POST['password_confirmation'] ?? ''),
    ];
    $errors = validate_required($data, ['name' => 'Full name', 'email' => 'Email', 'password' => 'Password']);
    if (!$errors && ($message = validate_email_value($data['email']))) $errors['email'] = $message;
    if (mb_strlen($data['name']) > 150) $errors['name'] = 'Full name must be 150 characters or fewer.';
    if ($data['phone'] !== '' && !preg_match('/^[0-9+() -]{7,30}$/', $data['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (strlen($data['password']) < 8) $errors['password'] = 'Password must contain at least 8 characters.';
    if ($data['password'] !== $data['password_confirmation']) $errors['password_confirmation'] = 'Passwords do not match.';
    if (fetch_one('SELECT id FROM users WHERE email=?', [$data['email']])) $errors['email'] = 'An account already uses this email.';

    if (!$errors) {
        query("INSERT INTO users(name,email,password,role,phone,status) VALUES(?,?,?,'customer',?,'Active')", [
            $data['name'], $data['email'], password_hash($data['password'], PASSWORD_DEFAULT), $data['phone'] ?: null,
        ]);
        login_user((int)db()->lastInsertId());
        flash('success', 'Your customer account was created successfully.');
        $fallback = url('customer/dashboard.php');
        $target = (string)($_SESSION['intended_url'] ?? $fallback);
        unset($_SESSION['intended_url']);
        if (!is_safe_intended_path($target, 'customer')) $target = $fallback;
        header('Location: ' . $target);
        exit;
    }
}

$pageTitle = 'Create Customer Account | DH Motorsport';
$pageDescription = 'Create a customer account to save vehicles and submit workshop appointment requests.';
$bodyClass = 'auth-body';
require APP_ROOT . '/includes/header.php';
?>
<section class="auth-page">
  <div class="container"><div class="row justify-content-center"><div class="col-lg-8">
    <div class="auth-card p-4 p-lg-5">
      <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Create account</li></ol></nav>
      <div class="text-center mb-4"><span class="brand-mark mb-3" aria-hidden="true"><i class="bi bi-person-plus"></i></span><h1 class="section-title">Create a customer account</h1><p class="text-secondary mb-0">Save vehicles, submit workshop requests and keep your service records together.</p></div>
      <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Check the highlighted information</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" novalidate data-submit-once>
        <?= csrf_field() ?>
        <div class="form-section">
          <h2 class="form-section-title">Contact information</h2><p class="form-text mb-3">Fields marked with <span class="required-mark">*</span> are required.</p>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Full name <?= required_mark() ?></label><input name="name" id="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= e($_POST['name'] ?? '') ?>" maxlength="150" autocomplete="name" required><?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone number <span class="text-secondary fw-normal">(optional)</span></label><input type="tel" name="phone" id="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" value="<?= e($_POST['phone'] ?? '') ?>" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="e.g. 012-345 6789"><?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?></div>
            <div class="col-12"><label class="form-label" for="email">Email address <?= required_mark() ?></label><input type="email" name="email" id="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($_POST['email'] ?? '') ?>" maxlength="190" autocomplete="email" inputmode="email" required><?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?></div>
          </div>
        </div>
        <div class="form-section">
          <h2 class="form-section-title">Create password</h2><p class="form-text mb-3">Use at least 8 characters. Do not reuse a password from another website.</p>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="registerPassword">Password <?= required_mark() ?></label><div class="input-group"><input type="password" name="password" id="registerPassword" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" minlength="8" autocomplete="new-password" required><button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle="registerPassword" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div><?php if (isset($errors['password'])): ?><div class="text-danger small mt-1"><?= e($errors['password']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirm password <?= required_mark() ?></label><input type="password" name="password_confirmation" id="password_confirmation" class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>" minlength="8" autocomplete="new-password" required><?php if (isset($errors['password_confirmation'])): ?><div class="invalid-feedback"><?= e($errors['password_confirmation']) ?></div><?php endif; ?></div>
          </div>
        </div>
        <button class="btn btn-brand w-100 rounded-pill py-2 mt-4" type="submit"><i class="bi bi-person-check" aria-hidden="true"></i> Create account</button>
      </form>
      <p class="text-center mt-4 mb-0">Already registered? <a href="<?= e(url('login.php')) ?>" class="fw-bold">Log in</a></p>
    </div>
  </div></div></div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
