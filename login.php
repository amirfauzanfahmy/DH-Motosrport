<?php
require __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) redirect(role_home_path());

$errors = [];
if (request_method('POST')) {
    verify_csrf();
    $email = strtolower(post_string('email'));
    $password = (string)($_POST['password'] ?? '');

    if (!rate_limit_login($email)) {
        $errors['login'] = 'Too many sign-in attempts. Wait 10 minutes before trying again.';
    } else {
        $account = fetch_one('SELECT * FROM users WHERE email=? LIMIT 1', [$email]);
        if (!$account || $account['status'] !== 'Active' || !password_verify($password, $account['password'])) {
            record_login_failure($email);
            $errors['login'] = 'The email or password is incorrect.';
        } else {
            clear_login_failures($email);
            login_user((int)$account['id']);
            $fallback = url(role_home_path($account['role']));
            $target = (string)($_SESSION['intended_url'] ?? $fallback);
            unset($_SESSION['intended_url']);
            if (!is_safe_intended_path($target, (string)$account['role'])) $target = $fallback;
            header('Location: ' . $target);
            exit;
        }
    }
}

$pageTitle = 'Log In | DH Motorsport';
$pageDescription = 'Log in to manage vehicles, appointment requests, bookings, payments and workshop activity.';
$bodyClass = 'auth-body';
require APP_ROOT . '/includes/header.php';
?>
<section class="auth-page">
  <div class="container"><div class="row justify-content-center"><div class="col-xl-9">
    <div class="auth-card"><div class="row g-0">
      <div class="col-lg-5">
        <div class="auth-side d-flex flex-column justify-content-between">
          <div>
            <span class="brand-mark mb-4" aria-hidden="true"><i class="bi bi-speedometer2"></i></span>
            <h1 class="display-6 fw-bold">Welcome back.</h1>
            <p class="text-white-50">Continue from your saved vehicles, requests, bookings and receipts.</p>
            <div class="auth-benefit"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Customer and administrator roles remain separated.</span></div>
            <div class="auth-benefit"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Your intended appointment flow continues after login.</span></div>
            <div class="auth-benefit"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Secure password verification and protected sessions.</span></div>
          </div>
          <?php if (app_config('show_demo_credentials', false)): ?>
          <div class="small border-top border-secondary pt-3 mt-4"><strong>Local demonstration accounts</strong><br>Admin: admin@example.com / Admin123!<br>Customer: customer@example.com / Customer123!</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-7 p-4 p-lg-5">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Log in</li></ol></nav>
        <h2 class="section-title h1 mb-2">Log in</h2>
        <p class="text-secondary">Enter the email and password registered to your account.</p>
        <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Unable to sign in</strong><div><?= e(implode(' ', array_values($errors))) ?></div></div><?php endif; ?>
        <form method="post" novalidate data-submit-once>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Email address <?= required_mark() ?></label>
            <input type="email" name="email" id="email" class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>" required autocomplete="email" inputmode="email" value="<?= e($_POST['email'] ?? '') ?>">
          </div>
          <div class="mb-2">
            <label class="form-label" for="loginPassword">Password <?= required_mark() ?></label>
            <div class="input-group"><input type="password" name="password" id="loginPassword" class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>" required autocomplete="current-password"><button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle="loginPassword" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
          </div>
          <p class="form-text mb-3">After login, customers return to the appointment page they originally selected.</p>
          <button class="btn btn-brand w-100 rounded-pill py-2" type="submit"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Log in</button>
        </form>
        <p class="text-center mt-4 mb-0">New to DH Motorsport? <a href="<?= e(url('register.php')) ?>" class="fw-bold">Create a customer account</a></p>
      </div>
    </div></div>
  </div></div></div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
