</main>
<footer class="site-footer mt-5">
  <div class="container py-5">
    <div class="row g-4 align-items-start">
      <div class="col-lg-5">
        <div class="d-flex align-items-center gap-2 mb-3"><span class="brand-mark" aria-hidden="true"><i class="bi bi-speedometer2"></i></span><strong class="fs-5">DH Motorsport</strong></div>
        <p class="footer-copy mb-3">Search real Malaysian automotive businesses, review available Google listing information and send an appointment request from one clear workflow.</p>
        <p class="small text-white-50 mb-0"><i class="bi bi-shield-check" aria-hidden="true"></i> Workshop dates, prices and service availability must be confirmed directly with the selected business.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h2 class="footer-heading">Explore</h2>
        <a href="<?= e(url('search.php')) ?>">Find workshops</a>
        <?php if (is_customer()): ?><a href="<?= e(url('compare.php')) ?>">Compare workshops</a><?php endif; ?>
        <a href="<?= e(url('register.php')) ?>">Create account</a>
      </div>
      <div class="col-6 col-lg-2">
        <h2 class="footer-heading">Account</h2>
        <?php if (is_customer()): ?>
          <a href="<?= e(url('customer/dashboard.php')) ?>">Dashboard</a>
          <a href="<?= e(url('customer/bookings.php')) ?>">Bookings</a>
          <a href="<?= e(url('customer/vehicles.php')) ?>">Vehicles</a>
        <?php elseif (is_admin()): ?>
          <a href="<?= e(url('admin/dashboard.php')) ?>">Admin dashboard</a>
          <a href="<?= e(url('admin/workshop-requests.php')) ?>">Requests to review</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>">Log in</a>
          <a href="<?= e(url('register.php')) ?>">Register</a>
        <?php endif; ?>
      </div>
      <div class="col-lg-3">
        <h2 class="footer-heading">Data source</h2>
        <p class="small text-white-50">Live workshop information is labelled and linked to Google Maps. Internal booking, payment and review records are kept separately in this system.</p>
        <div class="d-flex gap-3 flex-wrap"><a href="<?= e(url('privacy.php')) ?>">Privacy notice</a><a href="<?= e(url('terms.php')) ?>">Terms of use</a></div>
      </div>
    </div>
  </div>
  <div class="footer-bottom"><div class="container py-3 small d-flex justify-content-between flex-wrap gap-2"><span>&copy; <?= date('Y') ?> DH Motorsport</span><span>Malaysia · Plain PHP + MySQL</span></div></div>
</footer>
<button class="back-to-top" id="backToTop" type="button" aria-label="Back to top" title="Back to top"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
<div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite" aria-atomic="true"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_BASE_URL = <?= json_encode(rtrim(url(''), '/')) ?>;</script>
<script src="<?= e(versioned_asset('js/app.js')) ?>"></script>
<?php if (!empty($pageScripts)): foreach ($pageScripts as $script): ?>
<script src="<?= e(versioned_asset('js/' . $script)) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
