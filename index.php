<?php
require __DIR__ . '/includes/bootstrap.php';
$services = fetch_all("SELECT id,name FROM services WHERE status='Active' ORDER BY name");
$featuredServices = array_slice($services, 0, 8);
$pageTitle = 'Find Real Workshops Across Malaysia | DH Motorsport';
$pageDescription = 'Search real automotive workshops across Malaysia by location, service and priority, review live listing information and request an appointment when ready.';
$pageScripts = ['home-search.js'];
$bodyClass = 'landing-page';
require APP_ROOT . '/includes/header.php';
?>
<section class="hero hero-premium">
  <div class="hero-speed-lines" aria-hidden="true"></div>
  <div class="hero-checker" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row align-items-center g-5 hero-main-row">
      <div class="col-xl-7 col-lg-7">
        <div class="hero-copy-wrap" data-reveal>
          <span class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span> Malaysia-wide workshop discovery</span>
          <h1 class="hero-title mt-3">Your next trusted workshop is <span>closer than you think.</span></h1>
          <p class="hero-copy mt-4 mb-4">Search real Google-linked automotive businesses by location, service and priority. Review what is available, then request an appointment only when you are ready.</p>
          <div class="hero-actions d-flex flex-wrap gap-3 align-items-center">
            <a href="#mainSearch" class="btn btn-brand btn-lg rounded-pill px-4"><i class="bi bi-search" aria-hidden="true"></i> Start searching</a>
            <?php if (is_customer()): ?><a href="<?= e(url('compare.php')) ?>" class="btn btn-ghost-light btn-lg rounded-pill px-4"><i class="bi bi-columns-gap" aria-hidden="true"></i> Open comparison</a><?php endif; ?>
          </div>
          <div class="hero-proof mt-4" aria-label="Key platform benefits">
            <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> No account required to search</span>
            <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Real Google Maps listing links</span>
            <?php if (is_customer()): ?><span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Compare up to three workshops</span><?php else: ?><span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Clear appointment-request workflow</span><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-xl-5 col-lg-5">
        <div class="discovery-cockpit" data-reveal data-reveal-delay="120" aria-label="How the workshop finder works">
          <div class="cockpit-topbar">
            <div><span class="cockpit-live-dot" aria-hidden="true"></span><strong>Discovery cockpit</strong></div>
            <span class="cockpit-source"><i class="bi bi-google" aria-hidden="true"></i> Live listing data</span>
          </div>
          <div class="cockpit-map" aria-hidden="true">
            <span class="map-road road-one"></span>
            <span class="map-road road-two"></span>
            <span class="map-road road-three"></span>
            <span class="map-pin pin-one"><i class="bi bi-wrench-adjustable"></i></span>
            <span class="map-pin pin-two"><i class="bi bi-tools"></i></span>
            <span class="map-pin pin-three"><i class="bi bi-gear-wide-connected"></i></span>
            <span class="map-pulse"></span>
          </div>
          <div class="cockpit-flow">
            <div class="cockpit-step active"><span>01</span><div><strong>Search</strong><small>Location · Service · Priority</small></div><i class="bi bi-arrow-right" aria-hidden="true"></i></div>
            <div class="cockpit-step"><span>02</span><div><strong><?= is_customer() ? 'Compare' : 'Review' ?></strong><small>Rating · Reviews · Address</small></div><i class="bi bi-arrow-right" aria-hidden="true"></i></div>
            <div class="cockpit-step"><span>03</span><div><strong>Request</strong><small>Vehicle · Date · Time</small></div><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
          </div>
          <div class="cockpit-note"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Prices and availability are never invented. Confirm directly with the workshop.</span></div>
        </div>
      </div>
    </div>

    <form action="<?= e(url('search.php')) ?>" method="get" class="search-panel search-command-center" id="mainSearch" data-submit-once data-reveal>
      <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
      <div class="search-panel-header">
        <div class="d-flex align-items-center gap-3">
          <span class="search-panel-icon" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
          <div><strong>Launch a workshop search</strong><div class="small text-secondary">Three choices. One focused result list.</div></div>
        </div>
        <span class="search-secure-note"><i class="bi bi-shield-lock" aria-hidden="true"></i> Search first · account later</span>
      </div>
      <div class="row g-2 align-items-stretch">
        <div class="col-lg-4 col-md-6">
          <div class="search-step">
            <label for="location" class="d-block"><span class="search-step-number" aria-hidden="true">1</span>Location <?= required_mark() ?></label>
            <input class="form-control" name="location" id="location" placeholder="e.g. Kuala Selangor or 43000" autocomplete="address-level2" aria-describedby="locationHelp locationStatus" minlength="2" maxlength="120" required>
            <button class="btn btn-link location-control p-0 mt-1" type="button" id="useLocation"><i class="bi bi-crosshair" aria-hidden="true"></i> Use current location</button>
            <div id="locationHelp" class="form-text">Any Malaysian city, town, area or postcode.</div>
            <div id="locationStatus" class="visually-hidden" aria-live="polite"></div>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="search-step">
            <label for="service_id" class="d-block"><span class="search-step-number" aria-hidden="true">2</span>Service or problem <?= required_mark() ?></label>
            <select class="form-select" name="service_id" id="service_id" required>
              <option value="">Choose the service you need</option>
              <?php foreach ($services as $service): ?><option value="<?= (int)$service['id'] ?>"><?= e($service['name']) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text">Select the closest match. Confirm the exact service directly.</div>
          </div>
        </div>
        <div class="col-lg-4 col-md-12">
          <div class="search-step search-step-action">
            <label for="priority" class="d-block"><span class="search-step-number" aria-hidden="true">3</span>Main priority <?= required_mark() ?></label>
            <select class="form-select" name="priority" id="priority" required>
              <?php foreach (PRIORITIES as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-brand btn-search-launch w-100 rounded-pill mt-3" type="submit"><span>Search workshops</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></button>
          </div>
        </div>
      </div>
      <div class="search-shortcuts mt-3" aria-label="Quick search shortcuts">
        <span class="shortcut-label">Popular locations</span>
        <?php foreach (['Kuala Lumpur','Shah Alam','Johor Bahru','George Town','Kuching'] as $location): ?>
          <button type="button" class="shortcut-chip" data-location-shortcut="<?= e($location) ?>"><?= e($location) ?></button>
        <?php endforeach; ?>
      </div>
    </form>
  </div>
</section>

<section class="momentum-strip" aria-label="Platform highlights">
  <div class="container">
    <div class="momentum-grid">
      <div class="momentum-item"><strong>3</strong><span>simple search choices</span></div>
      <div class="momentum-divider" aria-hidden="true"></div>
      <div class="momentum-item"><strong>MY</strong><span>Malaysia-wide location search</span></div>
      <div class="momentum-divider" aria-hidden="true"></div>
      <div class="momentum-item"><strong><?= is_customer() ? '3×' : 'LIVE' ?></strong><span><?= is_customer() ? 'workshops per comparison' : 'Google-linked workshop results' ?></span></div>
      <div class="momentum-divider" aria-hidden="true"></div>
      <div class="momentum-item"><strong>1</strong><span>clear request workflow</span></div>
    </div>
  </div>
</section>

<section class="section-pad service-launchpad">
  <div class="container">
    <div class="row align-items-end g-4 mb-4">
      <div class="col-lg-7" data-reveal><span class="section-kicker"><i class="bi bi-wrench-adjustable-circle" aria-hidden="true"></i> Start with the problem</span><h2 class="section-title display-5 mt-3">Jump straight to the service you need.</h2><p class="section-lead mb-0">Choose a common service below, then add your location in the search panel. Every shortcut remains editable before you search.</p></div>
      <div class="col-lg-5 text-lg-end" data-reveal data-reveal-delay="80"><a class="text-link-arrow" href="#mainSearch">View the main search <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
    </div>
    <div class="service-orbit" data-reveal>
      <?php foreach ($featuredServices as $index => $service): ?>
        <button class="service-orbit-card" type="button" data-service-shortcut="<?= (int)$service['id'] ?>">
          <span class="service-orbit-index"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <span class="service-orbit-icon" aria-hidden="true"><i class="bi <?= e(match ($index % 6) {0 => 'bi-droplet-half',1 => 'bi-disc',2 => 'bi-snow',3 => 'bi-battery-charging',4 => 'bi-activity',default => 'bi-tools'}) ?>"></i></span>
          <span class="service-orbit-name"><?= e($service['name']) ?></span>
          <i class="bi bi-arrow-up-right service-orbit-arrow" aria-hidden="true"></i>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="experience-section section-pad">
  <div class="container">
    <div class="experience-bento">
      <article class="experience-card experience-card-large" data-reveal>
        <div class="experience-noise" aria-hidden="true"></div>
        <span class="section-kicker section-kicker-dark"><i class="bi bi-stars" aria-hidden="true"></i> Designed for confident decisions</span>
        <h2 class="display-5 fw-black mt-4">Less scrolling. More clarity.</h2>
        <p>Result cards bring the useful listing information forward: rating, reviews, address, opening status, Google Maps access and the next action.</p>
        <?php if (is_customer()): ?>
        <div class="comparison-demo" aria-hidden="true">
          <div class="comparison-demo-card"><span>Workshop A</span><strong>Selected</strong></div>
          <div class="comparison-demo-line"><i class="bi bi-arrow-left-right"></i></div>
          <div class="comparison-demo-card"><span>Workshop B</span><strong>Selected</strong></div>
        </div>
        <?php endif; ?>
        <a href="<?= e(url('search.php')) ?>" class="btn btn-light rounded-pill px-4 mt-4">Explore live results <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
      </article>
      <article class="experience-card" data-reveal data-reveal-delay="60">
        <span class="experience-icon"><i class="bi bi-google" aria-hidden="true"></i></span>
        <h3>Linked to the source</h3>
        <p>Live listings retain Google attribution and open directly in Google Maps for verification.</p>
      </article>
      <?php if (is_customer()): ?>
      <article class="experience-card experience-card-accent" data-reveal data-reveal-delay="120">
        <span class="experience-icon"><i class="bi bi-columns-gap" aria-hidden="true"></i></span>
        <h3>Comparison that stays focused</h3>
        <p>Select two or three workshops and review their available information side by side.</p>
        <a href="<?= e(url('compare.php')) ?>">Open comparison <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
      </article>
      <?php endif; ?>
      <article class="experience-card" data-reveal data-reveal-delay="180">
        <span class="experience-icon"><i class="bi bi-person-lock" aria-hidden="true"></i></span>
        <h3>Register only when needed</h3>
        <p>Guests can explore freely. Vehicle details are requested only when an appointment request begins.</p>
      </article>
      <article class="experience-card experience-card-gold" data-reveal data-reveal-delay="240">
        <span class="experience-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
        <h3>No invented promises</h3>
        <p>Quotations, exact services and appointment availability must be confirmed with the workshop.</p>
      </article>
    </div>
  </div>
</section>

<section class="section-pad process-stage">
  <div class="container">
    <div class="text-center mx-auto process-heading" data-reveal><span class="section-kicker"><i class="bi bi-signpost-split" aria-hidden="true"></i> Your journey</span><h2 class="section-title display-5 mt-3">From “I need a mechanic” to a clear next step.</h2><p class="section-lead mx-auto">The platform separates discovery from booking so the first step stays fast and the appointment request stays organised.</p></div>
    <div class="journey-track mt-5" data-reveal>
      <?php foreach ([
        ['01','bi-geo-alt','Choose the area','Search any Malaysian city, town, neighbourhood or postcode.'],
        ['02','bi-tools','Choose the service','Tell the platform what kind of automotive help you need.'],
        is_customer() ? ['03','bi-columns-gap','Compare the options','Select up to three live listings and review them side by side.'] : ['03','bi-card-checklist','Review the options','Check ratings, reviews, addresses and Google Maps links.'],
        ['04','bi-calendar2-check','Request the appointment','Sign in, add your vehicle and send a preferred date and time.'],
      ] as [$number,$icon,$title,$copy]): ?>
        <article class="journey-stop"><span class="journey-number"><?= e($number) ?></span><span class="journey-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span><h3><?= e($title) ?></h3><p><?= e($copy) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="pb-5 final-cta-section">
  <div class="container">
    <div class="final-cta" data-reveal>
      <div class="final-cta-lines" aria-hidden="true"></div>
      <div><span class="section-kicker section-kicker-dark">Your search starts here</span><h2 class="display-5 fw-black mt-3 mb-2">Turn workshop hunting into a three-step decision.</h2><p class="mb-0">Choose a location, service and priority. The rest of the workflow appears only when you need it.</p></div>
      <a href="#mainSearch" class="btn btn-brand btn-lg rounded-pill px-4 flex-shrink-0">Find my workshop <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
    </div>
  </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
