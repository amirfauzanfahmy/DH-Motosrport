<?php
require __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');
require_role('customer');

$uid = (int)user()['id'];
$placeId = get_string('place_id', post_string('place_id'));
$serviceId = (int)($_GET['service_id'] ?? $_POST['service_id'] ?? 0);

if (!preg_match('/^[A-Za-z0-9_-]{8,255}$/', $placeId)) {
    http_response_code(400);
    exit('Invalid workshop reference.');
}

$service = fetch_one("SELECT id,name FROM services WHERE id=? AND status='Active'", [$serviceId]);
if (!$service) {
    flash('warning', 'Choose a service before requesting an appointment.');
    redirect('search.php');
}

$workshop = google_place_details($placeId);
if (!$workshop) {
    http_response_code(404);
    $pageTitle = 'Workshop unavailable | DH Motorsport';
    require APP_ROOT . '/includes/header.php';
    echo '<section class="py-5"><div class="container"><div class="empty-state"><i class="bi bi-exclamation-circle"></i><h1 class="h3 mt-3">Workshop information is unavailable</h1><p class="text-secondary">Check your Google Places API configuration, then try the search again.</p><a class="btn btn-brand rounded-pill" href="'.e(url('search.php')).'">Back to search</a></div></div></section>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}

$vehicles = fetch_all(
    "SELECT v.*,mk.name make_name,md.name model_name
     FROM vehicles v
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     WHERE v.user_id=? ORDER BY v.created_at DESC",
    [$uid]
);

if (!$vehicles) {
    $_SESSION['after_vehicle_url'] = $_SERVER['REQUEST_URI'] ?? url('external-booking.php?' . http_build_query(['place_id'=>$placeId,'service_id'=>$serviceId]));
    flash('warning', 'Add your vehicle before requesting an appointment. You will return to this workshop afterward.');
    redirect('customer/vehicle-create.php');
}

$errors = [];
if (request_method('POST')) {
    verify_csrf();
    $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
    $preferredDate = post_string('preferred_date');
    $preferredTime = post_string('preferred_time');
    $problem = post_string('problem_description');

    $vehicle = fetch_one('SELECT id FROM vehicles WHERE id=? AND user_id=?', [$vehicleId, $uid]);
    if (!$vehicle) $errors[] = 'Choose one of your saved vehicles.';
    if ($message = validate_date_value($preferredDate, true)) $errors[] = $message;
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $preferredTime)) $errors[] = 'Choose a valid preferred time.';
    if (strlen($problem) > 2000) $errors[] = 'Problem description must be 2,000 characters or fewer.';

    if (!$errors) {
        $duplicate = fetch_one(
            "SELECT id FROM external_booking_requests
             WHERE user_id=? AND google_place_id=? AND preferred_date=? AND preferred_time=?
               AND status IN ('Pending','Contacted','Confirmed') LIMIT 1",
            [$uid, $placeId, $preferredDate, $preferredTime]
        );
        if ($duplicate) {
            $errors[] = 'You already have an active request for this workshop at the same date and time.';
        }
    }

    if (!$errors) {
        $reference = random_reference('REQ');
        query(
            "INSERT INTO external_booking_requests
             (request_reference,user_id,vehicle_id,service_id,google_place_id,preferred_date,preferred_time,problem_description,status)
             VALUES(?,?,?,?,?,?,?,?,'Pending')",
            [$reference, $uid, $vehicleId, $serviceId, $placeId, $preferredDate, $preferredTime, $problem ?: null]
        );
        flash('success', 'Appointment request submitted. It is not confirmed until the workshop accepts the preferred date and time.');
        redirect('customer/bookings.php?view=requests&created=1');
    }
}

$mapsUrl = $workshop['maps_url'] ?: google_maps_fallback_url($workshop['place_id']);
$pageTitle = 'Request Appointment | ' . $workshop['name'];
require APP_ROOT . '/includes/header.php';
?>
<script>
try { localStorage.removeItem('compareGooglePlaces'); } catch (error) { /* storage may be unavailable */ }
</script>
<section class="py-5">
<div class="container"><div class="row g-4 justify-content-center">
  <div class="col-lg-7">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb mb-2"><li class="breadcrumb-item"><a href="<?= e(url('search.php')) ?>">Search</a></li><li class="breadcrumb-item"><a href="<?= e(url('google-workshop.php?' . http_build_query(['place_id'=>$placeId,'service_id'=>$serviceId]))) ?>">Workshop details</a></li><li class="breadcrumb-item active" aria-current="page">Request appointment</li></ol></nav>
    <h1 class="section-title mt-2">Request an appointment</h1>
    <p class="text-secondary">Choose your vehicle and preferred time. This sends a request only; it does not guarantee a confirmed appointment.</p>
    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Request was not submitted</strong><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-card" novalidate data-submit-once>
      <?= csrf_field() ?>
      <input type="hidden" name="place_id" value="<?= e($placeId) ?>">
      <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
      <div class="mb-3">
        <label class="form-label" for="vehicle_id">Vehicle <?= required_mark() ?></label>
        <select name="vehicle_id" id="vehicle_id" class="form-select" required>
          <option value="">Choose saved vehicle</option>
          <?php foreach ($vehicles as $vehicle):
            $label = trim(vehicle_make_name($vehicle) . ' ' . vehicle_model_name($vehicle)); ?>
            <option value="<?= (int)$vehicle['id'] ?>" <?= (int)($_POST['vehicle_id'] ?? 0)===(int)$vehicle['id']?'selected':'' ?>><?= e($vehicle['plate_number'] . ' — ' . $label . ' (' . $vehicle['year'] . ')') ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-text"><a href="<?= e(url('customer/vehicle-create.php')) ?>">Add another vehicle</a></div>
      </div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="preferred_date">Preferred date <?= required_mark() ?></label><input type="date" name="preferred_date" id="preferred_date" min="<?= date('Y-m-d') ?>" class="form-control" value="<?= e($_POST['preferred_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="preferred_time">Preferred time <?= required_mark() ?></label><input type="time" name="preferred_time" id="preferred_time" class="form-control" value="<?= e($_POST['preferred_time'] ?? '10:00') ?>" required></div>
        <div class="col-12"><label class="form-label" for="problem_description">Problem details <span class="text-secondary fw-normal">(optional)</span></label><textarea name="problem_description" id="problem_description" rows="5" maxlength="2000" class="form-control" placeholder="Describe symptoms, warning lights or the work needed."><?= e($_POST['problem_description'] ?? '') ?></textarea></div>
      </div>
      <div class="alert alert-warning mt-4 mb-3"><strong>Important:</strong> DH Motorsport does not publish this workshop’s appointment schedule. The preferred date, price and availability must be confirmed with the workshop.</div>
      <button class="btn btn-brand btn-lg rounded-pill w-100" type="submit"><i class="bi bi-send-check" aria-hidden="true"></i> Submit appointment request</button>
    </form>
  </div>
  <aside class="col-lg-4">
    <div class="form-card booking-sticky google-content-block">
      <div class="google-results-attribution mb-2"><?= google_attribution_html($workshop['attributions']) ?></div>
      <h2 class="h4 fw-bold"><?= e($workshop['name']) ?></h2>
      <p class="text-secondary"><i class="bi bi-geo-alt"></i> <?= e($workshop['address']) ?></p>
      <div class="d-flex justify-content-between border-top border-bottom py-3"><span>Selected service</span><strong><?= e($service['name']) ?></strong></div>
      <div class="d-flex justify-content-between py-3"><span>Google rating</span><strong><?= number_format((float)$workshop['average_rating'], 1) ?>/5</strong></div>
      <a class="btn btn-outline-dark rounded-pill w-100" target="_blank" rel="noopener" href="<?= e(safe_external_url($mapsUrl, google_maps_fallback_url($placeId))) ?>"><i class="bi bi-map"></i> Check on Google Maps</a>
      <div class="google-results-attribution mt-3"><?= google_attribution_html($workshop['attributions']) ?></div>
    </div>
  </aside>
</div></div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
