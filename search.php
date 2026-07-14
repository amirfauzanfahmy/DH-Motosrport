<?php
require __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');

$filters = [
    'location' => get_string('location'),
    'service_id' => (int)($_GET['service_id'] ?? 0),
    'priority' => get_string('priority', 'best_match'),
    'lat' => $_GET['lat'] ?? null,
    'lng' => $_GET['lng'] ?? null,
    'max_distance' => $_GET['max_distance'] ?? '',
    'min_rating' => $_GET['min_rating'] ?? '',
    'open_now' => !empty($_GET['open_now']),
    'sort' => get_string('sort', 'recommended'),
    'page_token' => get_string('page_token'),
];

$services = fetch_all("SELECT id,name FROM services WHERE status='Active' ORDER BY name");
$selectedService = $filters['service_id'] > 0
    ? fetch_one("SELECT id,name FROM services WHERE id=? AND status='Active'", [$filters['service_id']])
    : null;
$searchAttempted = isset($_GET['location']) || isset($_GET['service_id']);
$searchError = null;
$results = [];
$nextPageToken = null;
$googleMapsFallback = ($filters['location'] !== '' && $selectedService)
    ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($selectedService['name'] . ' car repair workshop in ' . $filters['location'] . ', Malaysia')
    : 'https://www.google.com/maps/search/?api=1&query=car+repair+workshop+Malaysia';

if ($searchAttempted) {
    if ($filters['location'] === '' || !$selectedService || !array_key_exists($filters['priority'], PRIORITIES)) {
        $searchError = 'Select a location, service and priority to search.';
    } elseif (mb_strlen($filters['location']) < 2 || mb_strlen($filters['location']) > 120) {
        $searchError = 'Enter a Malaysian city, town, area or postcode using 2 to 120 characters.';
    } elseif (strcasecmp($filters['location'], 'Current location') === 0 && (!is_numeric($filters['lat']) || !is_numeric($filters['lng']))) {
        $searchError = 'Choose Use current location again or enter a Malaysian location manually.';
    } elseif (!google_places_enabled()) {
        $searchError = null;
    } else {
        $filters['service_name'] = $selectedService['name'];
        $googleResult = google_places_search($filters);
        $searchError = $googleResult['error'];
        $nextPageToken = $googleResult['next_page_token'];
        $results = $googleResult['places'];

        $results = array_values(array_filter($results, function (array $place) use ($filters): bool {
            if ((float)($filters['min_rating'] ?: 0) > (float)$place['average_rating']) return false;
            if (!empty($filters['open_now']) && empty($place['is_open_now'])) return false;
            if ((float)($filters['max_distance'] ?: 0) > 0 && $place['distance_km'] !== null && $place['distance_km'] > (float)$filters['max_distance']) return false;
            return true;
        }));
    }
}

$baseSearchParams = array_filter([
    'location' => $filters['location'],
    'service_id' => $filters['service_id'] ?: null,
    'priority' => $filters['priority'],
    'lat' => $filters['lat'],
    'lng' => $filters['lng'],
], static fn($value) => $value !== '' && $value !== null);

$pageTitle = 'Live Workshop Search Across Malaysia | DH Motorsport';
$pageDescription = 'Search live Google Maps automotive workshop listings across Malaysia using location, service and priority.';
$pageScripts = ['home-search.js', 'search.js'];
require APP_ROOT . '/includes/header.php';
?>
<section class="search-summary-bar">
  <div class="container">
    <div class="mb-3">
      <nav aria-label="Breadcrumb"><ol class="breadcrumb mb-1"><li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Home</a></li><li class="breadcrumb-item active" aria-current="page">Workshop search</li></ol></nav>
      <h1 class="h3 section-title mb-1">Find workshops across Malaysia</h1>
      <p class="text-secondary mb-0">Search real Google Maps listings using only location, service and priority.</p>
    </div>
    <form action="<?= e(url('search.php')) ?>" method="get" id="topSearch" data-submit-once>
      <input type="hidden" name="lat" id="lat" value="<?= e($filters['lat']) ?>">
      <input type="hidden" name="lng" id="lng" value="<?= e($filters['lng']) ?>">
      <div class="search-summary-grid">
        <div class="search-summary-field">
          <label for="location" class="form-label">Location <?= required_mark() ?></label>
          <input class="form-control" name="location" id="location" value="<?= e($filters['location']) ?>" placeholder="City, area or postcode in Malaysia" autocomplete="address-level2" aria-describedby="locationStatus" minlength="2" maxlength="120" required>
          <button class="btn btn-link location-control p-0 mt-1" type="button" id="useLocation"><i class="bi bi-crosshair" aria-hidden="true"></i> Use current location</button>
          <span id="locationStatus" class="visually-hidden" aria-live="polite"></span>
        </div>
        <div class="search-summary-field">
          <label for="service_id" class="form-label">Service <?= required_mark() ?></label>
          <select class="form-select" name="service_id" id="service_id" required>
            <option value="">Choose service</option>
            <?php foreach ($services as $service): ?><option value="<?= (int)$service['id'] ?>" <?= $filters['service_id'] === (int)$service['id'] ? 'selected' : '' ?>><?= e($service['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="search-summary-field">
          <label for="priority" class="form-label">Priority <?= required_mark() ?></label>
          <select class="form-select" name="priority" id="priority" required>
            <?php foreach (PRIORITIES as $key => $label): ?><option value="<?= e($key) ?>" <?= $filters['priority'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-brand px-4" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
      </div>
    </form>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <?php if (!google_places_enabled()): ?>
      <div class="alert alert-warning d-flex gap-3 align-items-start" role="status">
        <i class="bi bi-key fs-4" aria-hidden="true"></i>
        <div><strong>Live workshop search needs Google Places API setup.</strong><p class="mb-2">Add a restricted Places API (New) key in <code>config/google_places.php</code>. The website remains usable and provides a direct Google Maps fallback while the API is not configured.</p><a class="btn btn-sm btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e($googleMapsFallback) ?>"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Search directly on Google Maps</a></div>
      </div>
    <?php endif; ?>

    <?php if ($searchError): ?>
      <div class="alert alert-danger error-summary" role="alert"><div class="d-flex gap-2"><i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i><div><strong>Search could not be completed.</strong><div><?= e($searchError) ?></div></div></div></div>
    <?php endif; ?>

    <?php if (!$searchAttempted): ?>
      <div class="empty-state"><i class="bi bi-geo-alt" aria-hidden="true"></i><h2 class="h4 mt-3">Start with a location and service</h2><p class="text-secondary">Use the search form above. Vehicle information is not needed until you request an appointment.</p></div>
    <?php else: ?>
    <div class="d-lg-none mb-3">
      <button class="btn btn-outline-brand w-100 filter-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-controls="filterPanel" aria-expanded="false" data-filter-toggle><i class="bi bi-sliders" aria-hidden="true"></i> Show result filters</button>
    </div>

    <div class="row g-4">
      <aside class="col-lg-3" aria-label="Workshop result filters">
        <form method="get" id="searchFilters" class="filter-card" data-no-overlay="true">
          <div id="filterPanel" class="collapse d-lg-block">
            <?php foreach (['location','service_id','priority','lat','lng'] as $key): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($filters[$key] ?? '') ?>"><?php endforeach; ?>
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Filter results</h2><a class="small fw-bold" href="<?= e(url('search.php?' . http_build_query($baseSearchParams))) ?>">Reset</a></div>
            <div class="mb-3">
              <label for="max_distance">Maximum distance</label>
              <div class="input-group"><input id="max_distance" type="number" min="1" max="300" name="max_distance" value="<?= e($filters['max_distance']) ?>" class="form-control" placeholder="e.g. 20" aria-describedby="distanceHelp"><span class="input-group-text">km</span></div>
              <div class="form-text" id="distanceHelp">Available when current location is used.</div>
            </div>
            <div class="mb-3"><label for="min_rating">Minimum Google rating</label><select id="min_rating" name="min_rating" class="form-select"><option value="">Any rating</option><?php foreach ([3,3.5,4,4.5] as $rating): ?><option value="<?= $rating ?>" <?= (string)$filters['min_rating'] === (string)$rating ? 'selected' : '' ?>><?= $rating ?>+ stars</option><?php endforeach; ?></select></div>
            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="open_now" value="1" id="open_now" <?= $filters['open_now'] ? 'checked' : '' ?>><label class="form-check-label" for="open_now">Open now only</label></div>
            <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
            <button class="btn btn-brand w-100 rounded-pill" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filters</button>
            <p class="small text-secondary mt-3 mb-0">Google Maps does not provide repair quotations or appointment slots. Confirm service, price and date directly with the workshop.</p>
          </div>
        </form>
      </aside>

      <div class="col-lg-9">
        <?php if (is_customer()): ?>
        <form id="compareForm" action="<?= e(url('compare.php')) ?>" method="get" data-compare-form data-no-overlay="true">
          <input type="hidden" name="service_id" value="<?= (int)$filters['service_id'] ?>">
        </form>
        <?php endif; ?>
        <div class="results-toolbar results-toolbar-premium d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
          <div><div class="results-count"><?= count($results) ?> live result<?= count($results) === 1 ? '' : 's' ?> shown</div><div class="small text-secondary"><?= e($selectedService['name'] ?? 'Service') ?> near <?= e($filters['location'] ?: 'your location') ?></div></div>
          <div class="d-flex gap-2 flex-wrap align-items-center">
            <?php if (is_customer()): ?>
            <button id="compareSelected" class="btn btn-outline-brand rounded-pill compare-submit" type="submit" form="compareForm" aria-describedby="compareHint"><i class="bi bi-columns-gap" aria-hidden="true"></i> Compare selected <span class="badge text-bg-dark ms-1" id="compareCount">0</span></button>
            <span id="compareHint" class="visually-hidden">Select two or three workshops, then compare them side by side.</span>
            <?php endif; ?>
            <form method="get" class="d-flex" data-no-overlay="true">
              <?php foreach (['location','service_id','priority','lat','lng','max_distance','min_rating'] as $key): if (($filters[$key] ?? '') === '') continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($filters[$key]) ?>"><?php endforeach; ?>
              <?php if ($filters['open_now']): ?><input type="hidden" name="open_now" value="1"><?php endif; ?>
              <label class="visually-hidden" for="sort">Sort workshop results</label>
              <select name="sort" id="sort" class="form-select" data-auto-submit>
                <option value="recommended" <?= $filters['sort'] === 'recommended' ? 'selected' : '' ?>>Recommended</option>
                <option value="highest_rating" <?= $filters['sort'] === 'highest_rating' ? 'selected' : '' ?>>Highest rated</option>
                <option value="most_reviewed" <?= $filters['sort'] === 'most_reviewed' ? 'selected' : '' ?>>Most reviewed</option>
                <option value="closest" <?= $filters['sort'] === 'closest' ? 'selected' : '' ?>>Nearest</option>
              </select>
            </form>
          </div>
        </div>

        <?php if ($filters['priority'] === 'lowest_price'): ?><div class="alert alert-info" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> Google Maps does not provide repair quotations. Results use rating, review reliability and relevance; request a quotation before confirming.</div><?php endif; ?>
        <?php if ($filters['priority'] === 'earliest'): ?><div class="alert alert-info" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> Google Maps does not provide live appointment slots. Open businesses are prioritised, but your preferred date must be confirmed.</div><?php endif; ?>
        <?php if ($filters['priority'] === 'closest' && (!is_numeric($filters['lat']) || !is_numeric($filters['lng']))): ?><div class="alert alert-info" role="status"><i class="bi bi-crosshair" aria-hidden="true"></i> Use current location for calculated distance sorting. A typed location is ranked by Google relevance to that area.</div><?php endif; ?>

        <?php if (!$results && !$searchError): ?>
          <div class="empty-state"><i class="bi bi-search" aria-hidden="true"></i><h2 class="h4 mt-3">No matching workshop found</h2><p class="text-secondary"><?= google_places_enabled() ? 'Try a broader area name, nearby town, different service or clear the filters.' : 'Configure Google Places API to show live results inside this page.' ?></p><div class="d-flex gap-2 flex-wrap justify-content-center"><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('search.php?' . http_build_query($baseSearchParams))) ?>">Clear filters</a><a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e($googleMapsFallback) ?>"><i class="bi bi-map" aria-hidden="true"></i> Search Google Maps</a></div></div>
        <?php elseif ($results): ?>
          <div class="google-results-container">
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3"><div class="google-results-attribution"><?= google_attribution_html() ?></div><span class="source-label"><i class="bi bi-shield-check" aria-hidden="true"></i> Live data · confirm directly</span></div>
            <div class="d-grid gap-3">
              <?php foreach ($results as $resultIndex => $workshop):
                $mapsUrl = $workshop['maps_url'] ?: google_maps_fallback_url($workshop['place_id']);
                $compareInputId = 'compare-' . substr(hash('sha256', $workshop['place_id']), 0, 14);
                $detailsUrl = url('google-workshop.php?' . http_build_query(['place_id' => $workshop['place_id'], 'service_id' => $filters['service_id']]));
                $requestUrl = url('external-booking.php?' . http_build_query(['place_id' => $workshop['place_id'], 'service_id' => $filters['service_id']]));
              ?>
              <article class="workshop-card google-workshop-card" data-workshop-result>
                <div class="workshop-image google-place-image" aria-hidden="true"><span class="result-rank">#<?= (int)$resultIndex + 1 ?></span><i class="bi bi-tools"></i><span class="result-image-wordmark">DH</span></div>
                <div class="workshop-content">
                  <div class="d-flex justify-content-between gap-3">
                    <div class="min-w-0">
                      <span class="match-pill" title="Recommendation uses available rating, review count, opening status and distance information."><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i><?= (int)$workshop['match_score'] ?>% <?= e($workshop['match_label']) ?></span>
                      <h2 class="workshop-title mt-2"><a href="<?= e($detailsUrl) ?>"><?= e($workshop['name']) ?></a></h2>
                      <p class="workshop-address mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= e($workshop['address']) ?><?php if ($workshop['distance_km'] !== null): ?> · <?= number_format((float)$workshop['distance_km'], 1) ?> km away<?php endif; ?></span></p>
                    </div>
                    <div class="d-flex align-items-start gap-2 flex-shrink-0"><div class="text-end small d-none d-sm-block"><strong><?= $workshop['review_count'] ? 'Google rating' : 'No rating yet' ?></strong><br><span class="text-secondary"><?= (int)$workshop['review_count'] ?> review<?= $workshop['review_count'] === 1 ? '' : 's' ?></span></div><div class="rating-box" aria-label="Google rating <?= number_format((float)$workshop['average_rating'], 1) ?> out of 5"><?= number_format((float)$workshop['average_rating'], 1) ?></div></div>
                  </div>
                  <div class="row g-3 align-items-end mt-1">
                    <div class="col-xl-6">
                      <div class="fw-bold text-danger mb-1"><?= e($workshop['primary_type']) ?></div>
                      <div class="small text-secondary">Relevant to your <?= e($selectedService['name']) ?> search. Confirm the exact service directly.</div>
                      <div class="open-indicator <?= $workshop['is_open_now'] ? 'text-success' : 'text-secondary' ?> mt-2"><?= $workshop['is_open_now'] ? 'Open now' : 'Closed or opening status unavailable' ?></div>
                      <div class="small mt-2"><strong>Price:</strong> Contact for quotation</div>
                    </div>
                    <div class="col-xl-6">
                      <div class="result-actions">
                        <?php if (is_customer()): ?>
                        <span class="compare-control">
                          <input class="compare-toggle-input" type="checkbox" id="<?= e($compareInputId) ?>" name="place_ids[]" value="<?= e($workshop['place_id']) ?>" form="compareForm" data-compare-input data-compare-name="<?= e($workshop['name']) ?>">
                          <label class="btn btn-outline-brand rounded-pill compare-toggle-label" for="<?= e($compareInputId) ?>"><i class="bi bi-columns" aria-hidden="true"></i> <span data-compare-label>Compare</span></label>
                        </span>
                        <?php endif; ?>
                        <a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e(safe_external_url($mapsUrl, google_maps_fallback_url($workshop['place_id']))) ?>"><i class="bi bi-map" aria-hidden="true"></i> Maps</a>
                        <a class="btn btn-outline-brand rounded-pill" href="<?= e($detailsUrl) ?>">Details</a>
                        <a class="btn btn-brand rounded-pill" data-clear-compare href="<?= e($requestUrl) ?>">Request appointment</a>
                      </div>
                    </div>
                  </div>
                  <div class="google-results-attribution mt-3"><?= google_attribution_html($workshop['attributions']) ?></div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if ($nextPageToken):
            $nextParams = array_filter([
              'location' => $filters['location'], 'service_id' => $filters['service_id'], 'priority' => $filters['priority'],
              'lat' => $filters['lat'], 'lng' => $filters['lng'], 'max_distance' => $filters['max_distance'],
              'min_rating' => $filters['min_rating'], 'open_now' => $filters['open_now'] ? 1 : null, 'sort' => $filters['sort'],
              'page_token' => $nextPageToken,
            ], static fn($value) => $value !== '' && $value !== null);
          ?>
            <div class="text-center mt-4"><a class="btn btn-outline-brand rounded-pill px-4" href="<?= e(url('search.php?' . http_build_query($nextParams))) ?>">Load more live results <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php if (is_customer()): ?>
<div class="compare-dock" id="compareDock" hidden aria-live="polite">
  <div class="compare-dock-inner">
    <div class="compare-dock-icon" aria-hidden="true"><i class="bi bi-columns-gap"></i></div>
    <div class="compare-dock-copy"><strong><span id="compareDockCount">0</span> workshop<span id="compareDockPlural">s</span> selected</strong><span id="compareDockNames">Choose at least two workshops to compare.</span></div>
    <div class="compare-dock-actions">
      <button class="btn btn-sm btn-link text-white" type="button" id="clearCompare">Clear</button>
      <button class="btn btn-sm btn-warning rounded-pill px-3" type="submit" form="compareForm" id="compareDockSubmit"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Compare now</button>
    </div>
  </div>
</div>
<?php endif; ?>
<div id="loadingOverlay" class="loading-overlay" hidden aria-hidden="true"><div class="loading-card" role="status" aria-live="polite"><div class="spinner-border text-danger" aria-hidden="true"></div><div class="fw-bold mt-3">Updating live workshop results</div><div class="small text-secondary">This may take a few seconds.</div></div></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
