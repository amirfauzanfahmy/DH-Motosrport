<?php
require __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');

$placeId = get_string('place_id');
$serviceId = (int)($_GET['service_id'] ?? 0);
$service = $serviceId > 0 ? fetch_one("SELECT id,name FROM services WHERE id=? AND status='Active'", [$serviceId]) : null;
$workshop = google_place_details($placeId);

if (!$workshop) {
    http_response_code(404);
    $pageTitle = 'Workshop Unavailable | DH Motorsport';
    require APP_ROOT . '/includes/header.php';
    ?>
    <section class="py-5"><div class="container"><div class="empty-state"><i class="bi bi-cloud-slash" aria-hidden="true"></i><h1 class="h3 mt-3">Workshop details are unavailable</h1><p class="text-secondary">The live listing could not be loaded. Check the Google Places API configuration or return to the search results and try again.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('search.php')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to search</a></div></div></section>
    <?php
    require APP_ROOT . '/includes/footer.php';
    exit;
}

$mapsUrl = $workshop['maps_url'] ?: google_maps_fallback_url($workshop['place_id']);
$requestUrl = $service
    ? url('external-booking.php?' . http_build_query(['place_id' => $workshop['place_id'], 'service_id' => $serviceId]))
    : url('search.php');
$pageTitle = $workshop['name'] . ' | Live Workshop Details';
$pageDescription = 'View live Google Maps listing information and request an appointment with ' . $workshop['name'] . '.';
require APP_ROOT . '/includes/header.php';
?>
<section class="details-hero">
  <div class="container">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb mb-3"><li class="breadcrumb-item"><a class="text-warning" href="<?= e(url('index.php')) ?>">Home</a></li><li class="breadcrumb-item"><a class="text-warning" href="<?= e(url('search.php')) ?>">Workshop search</a></li><li class="breadcrumb-item text-white-50 active" aria-current="page">Workshop details</li></ol></nav>
    <div class="row align-items-end g-4">
      <div class="col-lg-8">
        <div class="google-results-attribution mb-2"><?= google_attribution_html($workshop['attributions']) ?></div>
        <h1 class="display-5 fw-bold mb-2"><?= e($workshop['name']) ?></h1>
        <p class="mb-3 text-white-50 d-flex gap-2 align-items-start"><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= e($workshop['address']) ?></span></p>
        <div class="d-flex gap-2 flex-wrap"><span class="badge bg-warning text-dark"><i class="bi bi-tools" aria-hidden="true"></i><?= e($workshop['primary_type']) ?></span><span class="badge <?= $workshop['is_open_now'] ? 'bg-success' : 'bg-secondary' ?>"><i class="bi <?= $workshop['is_open_now'] ? 'bi-door-open' : 'bi-clock' ?>" aria-hidden="true"></i><?= $workshop['is_open_now'] ? 'Open now' : 'Closed or status unavailable' ?></span><span class="badge bg-light text-dark"><i class="bi bi-google" aria-hidden="true"></i> Live listing</span></div>
      </div>
      <div class="col-lg-4 text-lg-end">
        <?php if ((int)$workshop['review_count'] > 0): ?><div class="d-inline-flex align-items-center gap-3"><div><strong class="fs-5">Google rating</strong><div class="text-white-50"><?= (int)$workshop['review_count'] ?> review<?= $workshop['review_count'] === 1 ? '' : 's' ?></div></div><div class="rating-box fs-3" aria-label="Google rating <?= number_format((float)$workshop['average_rating'], 1) ?> out of 5"><?= number_format((float)$workshop['average_rating'], 1) ?></div></div><?php else: ?><span class="badge bg-light text-dark">No Google rating available</span><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<section class="py-4">
  <div class="container"><div class="row g-4">
    <div class="col-lg-8">
      <section class="form-card" aria-labelledby="liveInformationHeading">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap"><div><span class="section-kicker">Live listing</span><h2 class="h4 fw-bold mt-2" id="liveInformationHeading">Workshop information</h2></div><span class="source-label"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Requested when this page opened</span></div>
        <p class="text-secondary">This information comes from Google Maps. DH Motorsport does not invent or permanently copy the workshop’s rating, opening status, quotation or appointment schedule.</p>
        <dl class="row g-3 mt-1 mb-0">
          <div class="col-md-6"><dt class="small text-secondary fw-normal">Address</dt><dd class="fw-bold mb-0"><?= e($workshop['address']) ?></dd></div>
          <div class="col-md-6"><dt class="small text-secondary fw-normal">Phone</dt><dd class="fw-bold mb-0"><?= e($workshop['phone'] ?: 'Not listed') ?></dd></div>
          <div class="col-md-6"><dt class="small text-secondary fw-normal">Selected service</dt><dd class="fw-bold mb-0"><?= e($service['name'] ?? 'Choose a service from search') ?></dd></div>
          <div class="col-md-6"><dt class="small text-secondary fw-normal">Price and availability</dt><dd class="fw-bold mb-0">Confirm directly with workshop</dd></div>
        </dl>
        <div class="form-actions">
          <a class="btn btn-outline-brand rounded-pill" target="_blank" rel="noopener" href="<?= e(safe_external_url($mapsUrl, google_maps_fallback_url($workshop['place_id']))) ?>"><i class="bi bi-map" aria-hidden="true"></i> Open in Google Maps</a>
          <?php if ($workshop['phone']): ?><a class="btn btn-outline-dark rounded-pill" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $workshop['phone'])) ?>"><i class="bi bi-telephone" aria-hidden="true"></i> Call workshop</a><?php endif; ?>
          <?php if ($workshop['website_url']): ?><a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e(safe_external_url($workshop['website_url'])) ?>"><i class="bi bi-globe" aria-hidden="true"></i> Visit website</a><?php endif; ?>
        </div>
      </section>

      <?php if ($workshop['opening_hours']): ?>
      <section class="form-card mt-4" aria-labelledby="openingHoursHeading"><h2 class="h4 fw-bold" id="openingHoursHeading">Opening hours</h2><p class="small text-secondary">Hours may change on public holidays. Confirm before travelling.</p><div class="list-group list-group-flush"><?php foreach ($workshop['opening_hours'] as $description): ?><div class="list-group-item px-0 py-2 bg-transparent"><?= e($description) ?></div><?php endforeach; ?></div></section>
      <?php else: ?>
      <section class="alert alert-info mt-4" role="status"><strong>Opening hours are not listed.</strong> Use Google Maps or call the workshop before visiting.</section>
      <?php endif; ?>
    </div>
    <aside class="col-lg-4" aria-label="Appointment request">
      <div class="form-card booking-sticky">
        <span class="section-kicker">Next step</span><h2 class="h4 fw-bold mt-2">Request an appointment</h2>
        <ol class="small text-secondary ps-3"><li class="mb-2">Log in or create a customer account.</li><li class="mb-2">Add or select your vehicle.</li><li>Choose a preferred date and time.</li></ol>
        <div class="form-hint-box mb-3"><strong>Request only:</strong> the workshop must confirm the date, service and quotation.</div>
        <a href="<?= e($requestUrl) ?>" data-clear-compare class="btn btn-brand btn-lg rounded-pill w-100"><?= $service ? 'Continue to appointment request' : 'Choose a service first' ?></a>
        <div class="google-results-attribution mt-3"><?= google_attribution_html($workshop['attributions']) ?></div>
      </div>
    </aside>
  </div></div>
</section>
<div class="mobile-book-cta"><a href="<?= e($requestUrl) ?>" data-clear-compare class="btn btn-brand w-100 rounded-pill"><?= $service ? 'Request appointment' : 'Choose service' ?></a></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
