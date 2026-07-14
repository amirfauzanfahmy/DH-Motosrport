<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$vehicles = fetch_all(
    "SELECT v.*,mk.name make_name,md.name model_name
     FROM vehicles v
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     WHERE v.user_id=? ORDER BY v.created_at DESC",
    [$uid]
);

if (!$vehicles) {
    $_SESSION['after_vehicle_url'] = $_SERVER['REQUEST_URI'] ?? url('booking.php');
    flash('warning', 'Add a vehicle before creating a booking. You will return to this booking afterward.');
    redirect('customer/vehicle-create.php');
}

$selectedWorkshop = (int)($_POST['workshop_id'] ?? $_GET['workshop_id'] ?? 0);
$selectedService = (int)($_POST['service_id'] ?? $_GET['service_id'] ?? 0);
$workshops = fetch_all("SELECT id,name,city FROM workshops WHERE status='Active' ORDER BY city,name");
$services = $selectedWorkshop ? fetch_all(
    "SELECT s.id,s.name,ws.price_min,ws.price_max,ws.duration_minutes
     FROM workshop_services ws
     JOIN services s ON s.id=ws.service_id
     WHERE ws.workshop_id=? AND ws.status='Active' ORDER BY s.name",
    [$selectedWorkshop]
) : [];
$errors = [];

if (request_method('POST')) {
    verify_csrf();
    $data = [
        'vehicle_id' => (int)($_POST['vehicle_id'] ?? 0),
        'workshop_id' => (int)($_POST['workshop_id'] ?? 0),
        'service_id' => (int)($_POST['service_id'] ?? 0),
        'preferred_date' => post_string('preferred_date'),
        'preferred_time' => post_string('preferred_time'),
        'problem_description' => post_string('problem_description'),
    ];

    if (!$data['vehicle_id'] || !fetch_one('SELECT id FROM vehicles WHERE id=? AND user_id=?', [$data['vehicle_id'], $uid])) {
        $errors[] = 'Choose one of your saved vehicles.';
    }
    $workshopService = fetch_one(
        "SELECT ws.*,w.name workshop_name,s.name service_name
         FROM workshop_services ws
         JOIN workshops w ON w.id=ws.workshop_id
         JOIN services s ON s.id=ws.service_id
         WHERE ws.workshop_id=? AND ws.service_id=? AND ws.status='Active' AND w.status='Active'",
        [$data['workshop_id'], $data['service_id']]
    );
    if (!$workshopService) $errors[] = 'Choose a valid workshop service.';
    if ($message = validate_date_value($data['preferred_date'], true)) $errors[] = $message;
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $data['preferred_time'])) $errors[] = 'Choose a valid appointment time.';
    if (strlen($data['problem_description']) > 2000) $errors[] = 'Problem details must be 2,000 characters or fewer.';

    $slot = fetch_one(
        "SELECT wa.*,
                (SELECT COUNT(*) FROM bookings b
                 WHERE b.workshop_id=wa.workshop_id AND b.preferred_date=wa.slot_date
                   AND b.preferred_time=wa.start_time AND b.status NOT IN ('Rejected','Cancelled')) used_slots
         FROM workshop_availability wa
         WHERE wa.workshop_id=? AND wa.slot_date=? AND wa.start_time=? AND wa.status='Available'",
        [$data['workshop_id'], $data['preferred_date'], $data['preferred_time']]
    );
    if (!$slot || (int)$slot['used_slots'] >= (int)$slot['capacity']) $errors[] = 'That workshop time slot is no longer available.';

    if (!$errors) {
        try {
            db()->beginTransaction();
            $lockedSlot = fetch_one(
                "SELECT * FROM workshop_availability
                 WHERE workshop_id=? AND slot_date=? AND start_time=? AND status='Available' FOR UPDATE",
                [$data['workshop_id'], $data['preferred_date'], $data['preferred_time']]
            );
            $used = (int)(fetch_one(
                "SELECT COUNT(*) c FROM bookings
                 WHERE workshop_id=? AND preferred_date=? AND preferred_time=?
                   AND status NOT IN ('Rejected','Cancelled')",
                [$data['workshop_id'], $data['preferred_date'], $data['preferred_time']]
            )['c'] ?? 0);
            if (!$lockedSlot || $used >= (int)$lockedSlot['capacity']) throw new RuntimeException('SLOT_UNAVAILABLE');

            $reference = random_reference('BKG');
            query(
                "INSERT INTO bookings
                 (booking_reference,user_id,vehicle_id,workshop_id,service_id,preferred_date,preferred_time,problem_description,status,estimated_price)
                 VALUES(?,?,?,?,?,?,?,?, 'Pending',?)",
                [$reference, $uid, $data['vehicle_id'], $data['workshop_id'], $data['service_id'], $data['preferred_date'], $data['preferred_time'], $data['problem_description'] ?: null, $workshopService['price_min']]
            );
            $bookingId = (int)db()->lastInsertId();
            query(
                "INSERT INTO booking_status_logs(booking_id,changed_by,from_status,to_status,remarks)
                 VALUES(?,?,NULL,'Pending','Booking submitted by customer.')",
                [$bookingId, $uid]
            );
            db()->commit();
            flash('success', 'Booking submitted. The workshop administrator can now approve or reschedule it.');
            redirect('customer/booking-view.php?id=' . $bookingId);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) db()->rollBack();
            if ($exception->getMessage() === 'SLOT_UNAVAILABLE') {
                $errors[] = 'That workshop time slot was just taken. Choose another available time.';
            } else {
                error_log($exception->getMessage());
                $errors[] = 'The booking could not be saved. Please try again.';
            }
        }
    }

    $selectedWorkshop = $data['workshop_id'];
    $selectedService = $data['service_id'];
    $services = fetch_all(
        "SELECT s.id,s.name,ws.price_min,ws.price_max,ws.duration_minutes
         FROM workshop_services ws
         JOIN services s ON s.id=ws.service_id
         WHERE ws.workshop_id=? AND ws.status='Active' ORDER BY s.name",
        [$selectedWorkshop]
    );
}

$pageTitle = 'Book a Workshop | DH Motorsport';
$pageScripts = ['booking.js'];
require APP_ROOT . '/includes/header.php';
?>
<section class="section-pad">
<div class="container">
    <div class="row justify-content-center"><div class="col-xl-10">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('search.php')) ?>">Find workshops</a></li><li class="breadcrumb-item active" aria-current="page">Create booking</li></ol></nav>
        <div class="page-heading mb-4"><div><h1 class="section-title mb-1">Book a workshop</h1><p class="text-secondary mb-0">Choose your saved vehicle, a service and an available appointment slot.</p></div><a href="<?= e(url('search.php')) ?>" class="btn btn-outline-brand rounded-pill"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to search</a></div>

        <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Booking was not submitted.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

        <form method="post" class="form-card" data-submit-once novalidate>
            <?= csrf_field() ?>
            <div class="form-section">
                <h2 class="form-section-title">1. Vehicle and workshop</h2>
                <p class="form-text mb-3">The selected workshop must be active in this system and offer the chosen service.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="vehicle_id">Your vehicle <?= required_mark() ?></label>
                        <select class="form-select" name="vehicle_id" id="vehicle_id" required>
                            <option value="">Choose vehicle</option>
                            <?php foreach ($vehicles as $vehicle): ?><option value="<?= (int)$vehicle['id'] ?>" <?= (int)($_POST['vehicle_id'] ?? 0) === (int)$vehicle['id'] ? 'selected' : '' ?>><?= e($vehicle['plate_number'] . ' · ' . trim(vehicle_make_name($vehicle) . ' ' . vehicle_model_name($vehicle)) . ' (' . $vehicle['year'] . ')') ?></option><?php endforeach; ?>
                        </select>
                        <div class="form-text"><a href="<?= e(url('customer/vehicle-create.php')) ?>">Add another vehicle</a></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="workshop_id">Workshop <?= required_mark() ?></label>
                        <select class="form-select" name="workshop_id" id="workshop_id" required>
                            <option value="">Choose workshop</option>
                            <?php foreach ($workshops as $workshop): ?><option value="<?= (int)$workshop['id'] ?>" <?= $selectedWorkshop === (int)$workshop['id'] ? 'selected' : '' ?>><?= e($workshop['name'] . ' · ' . $workshop['city']) ?></option><?php endforeach; ?>
                        </select>
                        <div class="form-text">Changing the workshop refreshes its available services.</div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">2. Service and appointment</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="service_id">Service <?= required_mark() ?></label>
                        <select class="form-select" name="service_id" id="service_id" required>
                            <option value="">Choose service</option>
                            <?php foreach ($services as $service): ?><option value="<?= (int)$service['id'] ?>" data-price-min="<?= e($service['price_min']) ?>" data-price-max="<?= e($service['price_max']) ?>" <?= $selectedService === (int)$service['id'] ? 'selected' : '' ?>><?= e($service['name']) ?> · <?= money($service['price_min']) ?>–<?= money($service['price_max']) ?></option><?php endforeach; ?>
                        </select>
                        <div id="pricePreview" class="form-text" aria-live="polite">Choose a service to see its estimated price range.</div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label" for="preferred_date">Preferred date <?= required_mark() ?></label>
                        <input type="date" name="preferred_date" id="preferred_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['preferred_date'] ?? '') ?>" required>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label" for="preferred_time">Available time <?= required_mark() ?></label>
                        <select name="preferred_time" id="preferred_time" class="form-select" data-selected-time="<?= e($_POST['preferred_time'] ?? '') ?>" required><option value="">Choose date first</option></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="problem_description">Problem or additional details</label>
                        <textarea name="problem_description" id="problem_description" class="form-control" rows="5" maxlength="2000" placeholder="Describe symptoms, warning lights, noises or special requests."><?= e($_POST['problem_description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-3"><i class="bi bi-info-circle" aria-hidden="true"></i> Prices are estimates. The workshop may confirm a final amount after inspection. No real bank payment is processed by this academic demonstration.</div>
            <div class="form-actions"><button class="btn btn-brand btn-lg rounded-pill px-5" type="submit"><i class="bi bi-calendar-check" aria-hidden="true"></i> Submit booking</button><a class="btn btn-outline-secondary rounded-pill" href="<?= e(url('search.php')) ?>">Cancel</a></div>
        </form>
    </div></div>
</div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
