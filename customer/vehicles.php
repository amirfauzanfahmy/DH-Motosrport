<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');
$uid = (int)user()['id'];

if (request_method('POST')) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $vehicle = fetch_one('SELECT id FROM vehicles WHERE id=? AND user_id=?', [$id, $uid]);
    if ($vehicle) {
        $bookingCount = (int)(fetch_one('SELECT COUNT(*) c FROM bookings WHERE vehicle_id=?', [$id])['c'] ?? 0);
        $requestCount = (int)(fetch_one('SELECT COUNT(*) c FROM external_booking_requests WHERE vehicle_id=?', [$id])['c'] ?? 0);
        if ($bookingCount + $requestCount > 0) {
            flash('danger', 'This vehicle has booking or workshop-request history and cannot be deleted.');
        } else {
            query('DELETE FROM vehicles WHERE id=? AND user_id=?', [$id, $uid]);
            flash('success', 'Vehicle deleted.');
        }
    }
    redirect('customer/vehicles.php');
}

$vehicles = fetch_all(
    "SELECT v.*,mk.name make_name,md.name model_name,
            (SELECT COUNT(*) FROM bookings b WHERE b.vehicle_id=v.id) booking_count,
            (SELECT COUNT(*) FROM external_booking_requests r WHERE r.vehicle_id=v.id) request_count
     FROM vehicles v
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     WHERE v.user_id=? ORDER BY v.created_at DESC",
    [$uid]
);
$pageTitle = 'My Vehicles';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
  <div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="section-title mb-1">My vehicles</h1><p class="text-secondary mb-0">Save vehicle details only when you are ready to request or create an appointment.</p></div><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/vehicle-create.php')) ?>"><i class="bi bi-plus"></i> Add vehicle</a></div>
  <div class="row g-4">
    <?php if (!$vehicles): ?><div class="col-12"><div class="empty-state"><i class="bi bi-car-front"></i><h2 class="h4 mt-3">No saved vehicles</h2><p class="text-secondary">Use Other if your make or model is not listed.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/vehicle-create.php')) ?>">Add your first vehicle</a></div></div><?php endif; ?>
    <?php foreach ($vehicles as $vehicle): $historyCount=(int)$vehicle['booking_count']+(int)$vehicle['request_count']; $name=trim(vehicle_make_name($vehicle).' '.vehicle_model_name($vehicle)); ?>
      <div class="col-lg-4 col-md-6"><div class="feature-card"><div class="d-flex justify-content-between"><span class="feature-icon"><i class="bi bi-car-front-fill"></i></span><span class="badge text-bg-light"><?= $historyCount ?> appointment record<?= $historyCount===1?'':'s' ?></span></div><h2 class="h4 fw-bold mt-3 mb-1"><?= e($vehicle['plate_number']) ?></h2><p class="text-secondary"><?= e($name.' · '.$vehicle['year']) ?><br><?= e($vehicle['color'] ?: 'Color not entered') ?></p><div class="d-flex gap-2"><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('customer/vehicle-edit.php?id='.$vehicle['id'])) ?>">Edit</a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$vehicle['id'] ?>"><button class="btn btn-outline-danger rounded-pill" data-confirm="Delete this vehicle?" <?= $historyCount?'disabled':'' ?>>Delete</button></form></div></div></div>
    <?php endforeach; ?>
  </div>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
