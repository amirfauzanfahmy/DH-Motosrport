<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('customer');
header('Cache-Control: no-store, private, max-age=0');

$rawPlaceIds = $_GET['place_ids'] ?? [];
if (is_string($rawPlaceIds)) {
    $rawPlaceIds = explode(',', $rawPlaceIds);
} elseif (!is_array($rawPlaceIds)) {
    $rawPlaceIds = [];
}

$placeIds = [];
foreach ($rawPlaceIds as $rawId) {
    if (!is_scalar($rawId)) continue;
    $id = trim((string)$rawId);
    if (preg_match('/^[A-Za-z0-9._-]{8,255}$/', $id) && !in_array($id, $placeIds, true)) {
        $placeIds[] = $id;
    }
    if (count($placeIds) >= 3) break;
}

$workshops = [];
$unavailableCount = 0;
foreach ($placeIds as $placeId) {
    $place = google_place_details($placeId);
    if ($place) {
        $workshops[] = $place;
    } else {
        $unavailableCount++;
    }
}

$serviceId = (int)($_GET['service_id'] ?? 0);
$service = $serviceId > 0 ? fetch_one("SELECT id,name FROM services WHERE id=? AND status='Active'", [$serviceId]) : null;
$highestRating = $workshops ? max(array_map(static fn(array $item): float => (float)$item['average_rating'], $workshops)) : 0.0;
$highestReviews = $workshops ? max(array_map(static fn(array $item): int => (int)$item['review_count'], $workshops)) : 0;
$pageTitle = 'Compare Live Workshops | DH Motorsport';
$pageDescription = 'Compare two or three live Google Maps automotive workshop listings side by side.';
$bodyClass = 'comparison-page';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main p-0 overflow-hidden">
<section class="comparison-hero">
  <div class="comparison-hero-grid" aria-hidden="true"></div>
  <div class="container position-relative">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb breadcrumb-dark mb-3"><li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li><li class="breadcrumb-item"><a href="<?= e(url('search.php')) ?>">Search</a></li><li class="breadcrumb-item active" aria-current="page">Compare</li></ol></nav>
    <div class="row align-items-end g-4">
      <div class="col-lg-8">
        <span class="eyebrow"><i class="bi bi-columns-gap" aria-hidden="true"></i> Decision mode</span>
        <h1 class="display-3 fw-black mt-3 mb-3">Put the workshops <span class="text-warning">side by side.</span></h1>
        <p class="comparison-hero-copy mb-0">Compare the live listing information Google currently provides. Quotations, exact service suitability and appointment availability still need direct confirmation.</p>
      </div>
      <div class="col-lg-4 text-lg-end"><a class="btn btn-light btn-lg rounded-pill px-4" href="<?= e(url('search.php')) ?>"><i class="bi bi-search" aria-hidden="true"></i> Find more workshops</a></div>
    </div>
    <?php if ($workshops): ?>
      <div class="comparison-meter mt-5" aria-label="Comparison contains <?= count($workshops) ?> workshops">
        <?php for ($position = 1; $position <= 3; $position++): ?>
          <span class="comparison-meter-slot <?= $position <= count($workshops) ? 'is-filled' : '' ?>"><i class="bi <?= $position <= count($workshops) ? 'bi-check2' : 'bi-plus' ?>" aria-hidden="true"></i><span><?= $position <= count($workshops) ? 'Workshop ' . $position : 'Open slot' ?></span></span>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="py-5"><div class="container">
  <?php if (!$workshops): ?>
    <div class="empty-state empty-state-premium">
      <span class="empty-orbit" aria-hidden="true"><i class="bi bi-columns-gap"></i></span>
      <h2 class="h3 mt-4">Your comparison board is empty</h2>
      <p class="text-secondary">Search for workshops, select at least two using the Compare controls, then choose <strong>Compare selected</strong>.</p>
      <a href="<?= e(url('search.php')) ?>" class="btn btn-brand btn-lg rounded-pill px-4"><i class="bi bi-search" aria-hidden="true"></i> Start workshop search</a>
    </div>
  <?php else: ?>
    <?php if (count($workshops) < 2): ?>
      <div class="alert alert-warning d-flex gap-3 align-items-start" role="status"><i class="bi bi-exclamation-triangle fs-4" aria-hidden="true"></i><div><strong>Add one more workshop for a meaningful comparison.</strong><p class="mb-0">One workshop is shown below. Return to search and select another listing to compare it side by side.</p></div></div>
    <?php endif; ?>
    <?php if ($unavailableCount > 0): ?>
      <div class="alert alert-info" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> <?= (int)$unavailableCount ?> selected listing<?= $unavailableCount === 1 ? '' : 's' ?> could not be loaded. The listing may have changed or the live provider may be temporarily unavailable.</div>
    <?php endif; ?>

    <div class="comparison-summary-bar mb-4">
      <div><span class="comparison-summary-icon" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span><div><strong><?= count($workshops) ?> workshop<?= count($workshops) === 1 ? '' : 's' ?> on the board</strong><span><?= $service ? 'Search context: ' . e($service['name']) : 'Select a service during your next search for a more focused request.' ?></span></div></div>
      <div class="google-results-attribution"><?= google_attribution_html() ?></div>
    </div>

    <div class="comparison-card-grid mb-4" style="--comparison-count: <?= max(1, count($workshops)) ?>">
      <?php foreach ($workshops as $index => $workshop):
        $mapsUrl = safe_external_url($workshop['maps_url'], google_maps_fallback_url($workshop['place_id']));
        $requestUrl = $service ? url('external-booking.php?' . http_build_query(['place_id' => $workshop['place_id'], 'service_id' => $serviceId])) : url('search.php');
        $isHighestRating = (int)$workshop['review_count'] > 0 && (float)$workshop['average_rating'] === $highestRating;
        $isMostReviewed = (int)$workshop['review_count'] > 0 && (int)$workshop['review_count'] === $highestReviews;
      ?>
      <article class="comparison-profile" data-reveal>
        <div class="comparison-profile-visual" aria-hidden="true"><span>0<?= (int)$index + 1 ?></span><i class="bi bi-wrench-adjustable"></i></div>
        <div class="comparison-profile-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <span class="source-label"><i class="bi bi-google" aria-hidden="true"></i> Live listing</span>
            <?php if ($workshop['is_open_now']): ?><span class="badge text-bg-success"><i class="bi bi-door-open" aria-hidden="true"></i> Open now</span><?php else: ?><span class="badge text-bg-secondary"><i class="bi bi-clock" aria-hidden="true"></i> Closed / unknown</span><?php endif; ?>
          </div>
          <h2 class="h4 fw-black mt-3 mb-2"><?= e($workshop['name']) ?></h2>
          <p class="small text-secondary mb-3"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($workshop['address']) ?></p>
          <div class="comparison-score-row">
            <div class="comparison-rating"><strong><?= (int)$workshop['review_count'] > 0 ? number_format((float)$workshop['average_rating'], 1) : '—' ?></strong><span><?= (int)$workshop['review_count'] ?> Google review<?= (int)$workshop['review_count'] === 1 ? '' : 's' ?></span></div>
            <div class="comparison-facts">
              <?php if ($isHighestRating): ?><span><i class="bi bi-star-fill" aria-hidden="true"></i> Highest rating selected</span><?php endif; ?>
              <?php if ($isMostReviewed): ?><span><i class="bi bi-people-fill" aria-hidden="true"></i> Most reviewed selected</span><?php endif; ?>
              <?php if (!$isHighestRating && !$isMostReviewed): ?><span><i class="bi bi-shield-check" aria-hidden="true"></i> Operational listing</span><?php endif; ?>
            </div>
          </div>
          <div class="d-grid gap-2 mt-4">
            <a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e($mapsUrl) ?>"><i class="bi bi-map" aria-hidden="true"></i> Open in Google Maps</a>
            <a class="btn btn-brand rounded-pill" <?= $service ? 'data-clear-compare' : '' ?> href="<?= e($requestUrl) ?>"><?= $service ? 'Request appointment' : 'Choose service first' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="table-card comparison-table-card" data-reveal>
      <div class="table-card-header"><div><h2 class="h5 fw-black mb-1">Detailed comparison</h2><p class="small text-secondary mb-0">Scroll horizontally on smaller screens.</p></div><span class="comparison-table-swipe"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Side-by-side view</span></div>
      <div class="table-responsive"><table class="table compare-table align-middle">
        <caption class="visually-hidden">Comparison of selected live workshop listings</caption>
        <thead><tr><th scope="col">Information</th><?php foreach ($workshops as $workshop): ?><th scope="col"><?= e($workshop['name']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php
          $rows = [
            ['Address', 'bi-geo-alt', fn($w) => e($w['address'])],
            ['Google rating', 'bi-star', fn($w) => (int)$w['review_count'] > 0 ? '<strong>' . number_format((float)$w['average_rating'], 1) . '/5</strong><br><small>' . (int)$w['review_count'] . ' reviews</small>' : 'No rating available'],
            ['Business type', 'bi-building-gear', fn($w) => e($w['primary_type'])],
            ['Opening status', 'bi-clock', fn($w) => $w['is_open_now'] ? '<span class="badge text-bg-success"><i class="bi bi-door-open" aria-hidden="true"></i> Open now</span>' : '<span class="badge text-bg-secondary"><i class="bi bi-clock" aria-hidden="true"></i> Closed or unavailable</span>'],
            ['Phone', 'bi-telephone', fn($w) => e($w['phone'] ?: 'Not listed')],
            ['Selected service', 'bi-tools', fn($w) => e($service['name'] ?? 'Choose during search')],
            ['Quotation', 'bi-cash-coin', fn($w) => 'Contact workshop'],
            ['Google Maps', 'bi-map', fn($w) => '<a class="btn btn-sm btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="' . e(safe_external_url($w['maps_url'], google_maps_fallback_url($w['place_id']))) . '"><i class="bi bi-map" aria-hidden="true"></i> Open Maps</a>'],
            ['Action', 'bi-arrow-up-right-circle', fn($w) => $service ? '<a class="btn btn-sm btn-brand rounded-pill" data-clear-compare href="' . e(url('external-booking.php?' . http_build_query(['place_id' => $w['place_id'], 'service_id' => $serviceId]))) . '">Request appointment</a>' : '<a class="btn btn-sm btn-outline-brand rounded-pill" href="' . e(url('search.php')) . '">Choose service</a>'],
          ];
          foreach ($rows as [$label, $icon, $render]):
        ?>
          <tr><th scope="row"><i class="bi <?= e($icon) ?> me-2 text-danger" aria-hidden="true"></i><?= e($label) ?></th><?php foreach ($workshops as $workshop): ?><td style="min-width:250px"><?= $render($workshop) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <div class="google-results-attribution mt-3"><?= google_attribution_html() ?></div>
  <?php endif; ?>
</div></section>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
