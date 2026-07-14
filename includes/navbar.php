<?php
$currentPath = current_path();
$accountLabel = is_admin() ? 'Administrator' : (is_customer() ? 'Customer account' : 'Account');
?>
<nav class="navbar navbar-expand-lg app-navbar sticky-top" data-bs-theme="dark" aria-label="Primary navigation">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>" aria-label="DH Motorsport home">
      <span class="brand-mark" aria-hidden="true"><i class="bi bi-speedometer2"></i></span>
      <span>DH <em>Motorsport</em></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Open navigation menu">
      <span class="navbar-toggler-icon" aria-hidden="true"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-3 mb-lg-0">
        <li class="nav-item"><a class="nav-link <?= is_active_path('/search.php') ?>" <?= str_contains($currentPath, '/search.php') ? 'aria-current="page"' : '' ?> href="<?= e(url('search.php')) ?>"><i class="bi bi-search d-lg-none" aria-hidden="true"></i> Find workshops</a></li>
        <?php if (is_customer()): ?>
          <li class="nav-item"><a id="navCompareLink" data-compare-nav class="nav-link <?= is_active_path('/compare.php') ?>" <?= str_contains($currentPath, '/compare.php') ? 'aria-current="page"' : '' ?> href="<?= e(url('compare.php')) ?>"><i class="bi bi-columns-gap d-lg-none" aria-hidden="true"></i> Compare <span class="nav-compare-count" id="navCompareCount" hidden>0</span></a></li>
          <li class="nav-item"><a class="nav-link <?= is_active_path('/customer/') ?>" <?= str_contains($currentPath, '/customer/') ? 'aria-current="page"' : '' ?> href="<?= e(url('customer/dashboard.php')) ?>"><i class="bi bi-person-circle d-lg-none" aria-hidden="true"></i> My account</a></li>
        <?php elseif (is_admin()): ?>
          <li class="nav-item"><a class="nav-link <?= is_active_path('/admin/') ?>" <?= str_contains($currentPath, '/admin/') ? 'aria-current="page"' : '' ?> href="<?= e(url('admin/dashboard.php')) ?>"><i class="bi bi-shield-check d-lg-none" aria-hidden="true"></i> Admin</a></li>
        <?php endif; ?>
      </ul>
      <div class="navbar-account d-flex align-items-center gap-2 flex-wrap">
        <?php if (is_logged_in()): ?>
          <span class="user-chip" title="<?= e($accountLabel) ?>"><i class="bi bi-person-circle" aria-hidden="true"></i><span><?= e(user()['name']) ?></span><small><?= e(is_admin() ? 'Admin' : 'Customer') ?></small></span>
          <form action="<?= e(url('logout.php')) ?>" method="post" class="m-0" data-submit-once><?= csrf_field() ?><button class="btn btn-outline-light btn-sm rounded-pill px-3" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Logout</button></form>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">Log in</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-brand btn-sm rounded-pill px-3">Create account</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
