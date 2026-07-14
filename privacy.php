<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Privacy Notice | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<section class="py-5"><div class="container" style="max-width:900px">
  <h1 class="section-title">Privacy notice</h1>
  <p class="text-secondary">Last updated: <?= e(date('j F Y')) ?></p>
  <div class="form-card">
    <h2 class="h5 fw-bold">Information stored by DH Motorsport</h2>
    <p>When you create an account, the system stores the details you submit, such as your name, email, phone number, saved vehicles and appointment requests. Passwords are stored as secure password hashes.</p>
    <h2 class="h5 fw-bold mt-4">Live Google Maps workshop information</h2>
    <p>Public workshop searches request current business information from Google Maps Platform. DH Motorsport does not permanently copy workshop names, addresses, ratings, phone numbers or opening hours from those live results. When you send an appointment request, the system stores the Google place ID so the current listing can be requested again.</p>
    <p>Your use of Google Maps content is also subject to the <a target="_blank" rel="noopener" href="https://policies.google.com/privacy">Google Privacy Policy</a>.</p>
    <h2 class="h5 fw-bold mt-4">Location information</h2>
    <p>Browser geolocation is optional. Coordinates are submitted only with the current search request to rank nearby results. They are not stored in the application database.</p>
    <h2 class="h5 fw-bold mt-4">Payments</h2>
    <p>The included payment module is an academic simulation. It does not process real bank transactions and does not store full payment-card numbers.</p>
    <h2 class="h5 fw-bold mt-4">Security and access</h2>
    <p>Account information is available only to the signed-in customer and authorized administrators, subject to the role checks implemented in the system.</p>
  </div>
</div></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
