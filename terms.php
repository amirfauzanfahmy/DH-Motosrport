<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Terms of Use | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<section class="py-5"><div class="container" style="max-width:900px">
  <h1 class="section-title">Terms of use</h1>
  <p class="text-secondary">Last updated: <?= e(date('j F Y')) ?></p>
  <div class="form-card">
    <h2 class="h5 fw-bold">Workshop search</h2>
    <p>Live workshop results are provided through Google Maps Platform. Results may change and are not guaranteed to include every workshop in a location. Always verify the business, service, price and opening status using the linked Google Maps listing or by contacting the workshop.</p>
    <p>Google Maps content is governed by the <a target="_blank" rel="noopener" href="https://maps.google.com/help/terms_maps/">Google Maps/Google Earth Additional Terms of Service</a> and the <a target="_blank" rel="noopener" href="https://policies.google.com/terms">Google Terms of Service</a>.</p>
    <h2 class="h5 fw-bold mt-4">Appointment requests</h2>
    <p>An appointment request is not a confirmed booking. Confirmation occurs only after the selected workshop accepts the requested date, time, service and quotation.</p>
    <h2 class="h5 fw-bold mt-4">Accuracy</h2>
    <p>DH Motorsport does not guarantee third-party workshop information, ratings, prices or availability. Customers should confirm details directly before travelling or paying.</p>
    <h2 class="h5 fw-bold mt-4">Academic payment demonstration</h2>
    <p>The included payment feature records demonstration data only and must not be represented as a real payment gateway.</p>
    <h2 class="h5 fw-bold mt-4">Acceptable use</h2>
    <p>Do not misuse the search service, attempt unauthorized access, submit false appointment requests or interfere with the website’s operation.</p>
  </div>
</div></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
