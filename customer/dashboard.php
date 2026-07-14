<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');
$uid = (int)user()['id'];

$stats = [
    'vehicles' => (int)(fetch_one('SELECT COUNT(*) c FROM vehicles WHERE user_id=?', [$uid])['c'] ?? 0),
    'managed' => (int)(fetch_one("SELECT COUNT(*) c FROM bookings WHERE user_id=? AND status NOT IN ('Completed','Rejected','Cancelled')", [$uid])['c'] ?? 0),
    'requests' => (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests WHERE user_id=? AND status NOT IN ('Completed','Rejected','Cancelled')", [$uid])['c'] ?? 0),
    'active_requests' => (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests WHERE user_id=? AND status IN ('Pending','Contacted','Confirmed')", [$uid])['c'] ?? 0),
    'unpaid' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid' WHERE b.user_id=? AND b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests r LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id AND ep.status='Paid' WHERE r.user_id=? AND r.status='Confirmed' AND r.quoted_price>0 AND ep.id IS NULL) c", [$uid, $uid])['c'] ?? 0),
    'payments' => (float)(fetch_one("SELECT (SELECT COALESCE(SUM(total_paid),0) FROM payments WHERE user_id=? AND status='Paid') + (SELECT COALESCE(SUM(total_paid),0) FROM external_request_payments WHERE user_id=? AND status='Paid') c", [$uid, $uid])['c'] ?? 0),
    'review_ready' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN reviews rv ON rv.booking_id=b.id WHERE b.user_id=? AND b.status='Completed' AND rv.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests er LEFT JOIN external_request_reviews erv ON erv.external_request_id=er.id WHERE er.user_id=? AND er.status='Completed' AND erv.id IS NULL) c", [$uid, $uid])['c'] ?? 0),
];
$stats['appointments'] = $stats['managed'] + $stats['requests'];

$subscription = fetch_one("SELECT us.*,sp.plan_name,sp.discount_percentage FROM user_subscriptions us JOIN subscription_plans sp ON sp.id=us.subscription_plan_id WHERE us.user_id=? AND us.status='Active' AND us.ends_at>NOW() ORDER BY us.ends_at DESC LIMIT 1", [$uid]);
$nextManaged = fetch_one("SELECT b.*,w.name workshop_name,s.name service_name,v.plate_number FROM bookings b JOIN workshops w ON w.id=b.workshop_id JOIN services s ON s.id=b.service_id JOIN vehicles v ON v.id=b.vehicle_id WHERE b.user_id=? AND b.preferred_date>=CURDATE() AND b.status NOT IN ('Rejected','Cancelled','Completed') ORDER BY b.preferred_date,b.preferred_time LIMIT 1", [$uid]);
$nextRequest = fetch_one("SELECT r.*,s.name service_name,v.plate_number,ep.id payment_id,ep.status payment_status,ep.total_paid FROM external_booking_requests r JOIN services s ON s.id=r.service_id JOIN vehicles v ON v.id=r.vehicle_id LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id WHERE r.user_id=? AND r.preferred_date>=CURDATE() AND r.status NOT IN ('Rejected','Cancelled','Completed') ORDER BY r.preferred_date,r.preferred_time LIMIT 1", [$uid]);
if ($nextRequest) $nextRequest['place'] = google_place_details($nextRequest['google_place_id']);

$nextActivity = null;
if ($nextManaged && $nextRequest) {
    $managedTime = strtotime($nextManaged['preferred_date'] . ' ' . $nextManaged['preferred_time']);
    $requestTime = strtotime($nextRequest['preferred_date'] . ' ' . $nextRequest['preferred_time']);
    $nextActivity = $requestTime < $managedTime ? ['type' => 'request', 'data' => $nextRequest] : ['type' => 'managed', 'data' => $nextManaged];
} elseif ($nextManaged) {
    $nextActivity = ['type' => 'managed', 'data' => $nextManaged];
} elseif ($nextRequest) {
    $nextActivity = ['type' => 'request', 'data' => $nextRequest];
}

$recentManaged = fetch_all("SELECT b.id,b.booking_reference reference,b.status,b.created_at,b.preferred_date,b.preferred_time,w.name workshop_name,s.name service_name,v.plate_number,p.status payment_status,p.id payment_id,rv.id review_id FROM bookings b JOIN workshops w ON w.id=b.workshop_id JOIN services s ON s.id=b.service_id JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN payments p ON p.booking_id=b.id LEFT JOIN reviews rv ON rv.booking_id=b.id WHERE b.user_id=? ORDER BY b.created_at DESC LIMIT 4", [$uid]);
$recentRequests = fetch_all("SELECT r.id,r.request_reference reference,r.status,r.created_at,r.preferred_date,r.preferred_time,r.google_place_id,r.quoted_price,s.name service_name,v.plate_number,ep.id payment_id,ep.status payment_status,ep.total_paid,erv.id review_id FROM external_booking_requests r JOIN services s ON s.id=r.service_id JOIN vehicles v ON v.id=r.vehicle_id LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id LEFT JOIN external_request_reviews erv ON erv.external_request_id=r.id WHERE r.user_id=? ORDER BY r.created_at DESC LIMIT 4", [$uid]);
$recentActivity = [];
foreach ($recentManaged as $item) $recentActivity[] = ['type' => 'managed', 'data' => $item];
foreach ($recentRequests as $item) $recentActivity[] = ['type' => 'request', 'data' => $item];
usort($recentActivity, static fn(array $a, array $b): int => strcmp($b['data']['created_at'], $a['data']['created_at']));
$recentActivity = array_slice($recentActivity, 0, 6);
foreach ($recentActivity as &$activity) {
    if ($activity['type'] === 'request') {
        $place = google_place_details($activity['data']['google_place_id']);
        $activity['data']['workshop_name'] = $place['name'] ?? 'Live workshop request';
    }
}
unset($activity);

$pageTitle = 'Customer Dashboard';
$pageDescription = 'Manage vehicles, workshop requests, bookings, payments, reviews and subscriptions from one connected customer account.';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
  <header class="page-header">
    <div class="page-header-copy"><span class="section-kicker">Customer account</span><h1 class="section-title mt-2 mb-1">Welcome, <?= e(user()['name']) ?></h1><p class="text-secondary mb-0">Your workshop requests and managed bookings now move through one connected account journey.</p></div>
    <a href="<?= e(url('search.php')) ?>" class="btn btn-brand rounded-pill"><i class="bi bi-search" aria-hidden="true"></i> Find a workshop</a>
  </header>

  <?php if ($stats['vehicles'] === 0): ?>
    <div class="alert alert-warning attention-card d-flex justify-content-between align-items-center flex-wrap gap-3" role="status"><div><strong>Add your first vehicle</strong><div class="small">A saved vehicle is required before an appointment request can be submitted.</div></div><a class="btn btn-dark rounded-pill" href="<?= e(url('customer/vehicle-create.php')) ?>">Add vehicle</a></div>
  <?php endif; ?>

  <?php if ($stats['review_ready'] > 0): ?>
    <div class="alert alert-warning attention-card d-flex justify-content-between align-items-center flex-wrap gap-3" role="status">
      <div><strong><i class="bi bi-star-fill me-1" aria-hidden="true"></i> How was the completed service?</strong><div class="small">Your feedback is requested for <?= (int)$stats['review_ready'] ?> completed service<?= $stats['review_ready'] === 1 ? '' : 's' ?>.</div></div>
      <a class="btn btn-dark rounded-pill" href="<?= e(url('customer/reviews.php')) ?>">Review the work</a>
    </div>
  <?php endif; ?>

  <nav class="customer-flow mb-4" aria-label="Service journey">
    <a class="<?= $stats['vehicles'] > 0 ? 'is-complete' : 'is-current' ?>" href="<?= e(url('customer/vehicles.php')) ?>"><span>1</span><i class="bi bi-car-front" aria-hidden="true"></i><strong>Vehicle</strong><small><?= $stats['vehicles'] > 0 ? $stats['vehicles'] . ' saved' : 'Add your car' ?></small></a>
    <a href="<?= e(url('search.php')) ?>"><span>2</span><i class="bi bi-search" aria-hidden="true"></i><strong>Find</strong><small>Search workshops</small></a>
    <a class="<?= $stats['appointments'] > 0 ? 'is-complete' : '' ?>" href="<?= e(url('customer/bookings.php')) ?>"><span>3</span><i class="bi bi-calendar-check" aria-hidden="true"></i><strong>Track</strong><small><?= $stats['appointments'] ?> appointment item<?= $stats['appointments'] === 1 ? '' : 's' ?></small></a>
    <a class="<?= $stats['unpaid'] > 0 ? 'is-current' : '' ?>" href="<?= e(url('customer/payments.php')) ?>"><span>4</span><i class="bi bi-credit-card" aria-hidden="true"></i><strong>Pay</strong><small><?= $stats['unpaid'] > 0 ? $stats['unpaid'] . ' needs action' : 'Receipts & records' ?></small></a>
    <a class="<?= $stats['review_ready'] > 0 ? 'is-current' : '' ?>" href="<?= e(url('customer/reviews.php')) ?>"><span>5</span><i class="bi bi-star" aria-hidden="true"></i><strong>Review</strong><small><?= $stats['review_ready'] > 0 ? $stats['review_ready'] . ' ready now' : 'After completion' ?></small></a>
  </nav>

  <div class="row g-3 mb-4">
    <?php foreach ([
      ['Saved vehicles', $stats['vehicles'], 'bi-car-front', 'customer/vehicles.php'],
      ['Active bookings', $stats['appointments'], 'bi-calendar-check', 'customer/bookings.php'],
      ['Active requests', $stats['active_requests'], 'bi-send-check', 'customer/bookings.php?view=requests'],
      ['Payment needed', $stats['unpaid'], 'bi-wallet2', 'customer/payments.php'],
    ] as [$label,$value,$icon,$link]): ?>
    <div class="col-xl-3 col-sm-6"><a class="stat-card d-block text-dark" href="<?= e(url($link)) ?>"><div class="d-flex justify-content-between align-items-start"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= (int)$value ?></div></div><span class="feature-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span></div></a></div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <section class="form-card h-100" aria-labelledby="nextAppointmentHeading">
        <div class="d-flex justify-content-between align-items-start gap-3">
          <div><div class="small text-secondary">Next appointment activity</div><h2 class="h4 fw-bold mt-1" id="nextAppointmentHeading"><?php if (!$nextActivity): ?>No upcoming appointment<?php elseif ($nextActivity['type'] === 'managed'): ?><?= e($nextActivity['data']['workshop_name']) ?><?php else: ?><?= e($nextActivity['data']['place']['name'] ?? 'Live workshop request') ?><?php endif; ?></h2></div>
          <?php if ($nextActivity): $nextStatusValue = $nextActivity['type'] === 'request' && ($nextActivity['data']['payment_status'] ?? null) === 'Paid' ? 'Paid' : $nextActivity['data']['status']; ?><span class="badge text-bg-<?= e(badge_class($nextStatusValue)) ?>"><i class="bi <?= e(status_icon($nextStatusValue)) ?>" aria-hidden="true"></i><?= e($nextActivity['type'] === 'request' ? external_request_status_label($nextActivity['data']['status'], $nextActivity['data']['payment_status'] ?? null) : $nextActivity['data']['status']) ?></span><?php endif; ?>
        </div>
        <?php if ($nextActivity): $activity = $nextActivity['data']; ?>
          <div class="row g-3 mt-1"><div class="col-sm-6"><div class="small text-secondary">Preferred appointment</div><strong><?= e(human_date($activity['preferred_date'], 'D, j M Y') . ' · ' . human_date($activity['preferred_time'], 'g:i A')) ?></strong></div><div class="col-sm-6"><div class="small text-secondary">Vehicle and service</div><strong><?= e($activity['plate_number'] . ' · ' . $activity['service_name']) ?></strong></div></div>
          <?php $nextRequestPaymentDue = $nextActivity['type'] === 'request' && external_request_payment_due($activity); ?>
          <div class="booking-next-step mt-3"><i class="bi <?= $nextActivity['type'] === 'managed' ? 'bi-building-check' : 'bi-google' ?>" aria-hidden="true"></i><div><strong><?= $nextActivity['type'] === 'managed' ? 'DH-managed booking' : 'Live workshop request' ?></strong><span><?php if ($nextActivity['type'] === 'managed'): ?>Payment and review actions will appear when this booking becomes eligible.<?php elseif ($nextRequestPaymentDue): ?>The workshop approved this request. Pay <?= e(money($activity['quoted_price'])) ?> to confirm your appointment.<?php elseif (($activity['payment_status'] ?? null) === 'Paid'): ?>Payment is complete and the appointment is confirmed.<?php else: ?>The administrator is coordinating approval with the independent workshop.<?php endif; ?></span></div></div>
          <?php if ($nextRequestPaymentDue): ?><a class="btn btn-brand rounded-pill mt-4" href="<?= e(url('customer/external-payment-create.php?request_id=' . (int)$activity['id'])) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i> Pay to confirm</a><?php else: ?><a class="btn btn-outline-brand rounded-pill mt-4" href="<?= e($nextActivity['type'] === 'managed' ? url('customer/booking-view.php?id=' . $activity['id']) : url('customer/bookings.php?view=requests')) ?>">View appointment activity</a><?php endif; ?>
        <?php else: ?>
          <p class="text-secondary">Search for a workshop, submit a request and track every update from the Bookings page.</p><div class="d-flex gap-2 flex-wrap"><a class="btn btn-brand rounded-pill" href="<?= e(url('search.php')) ?>">Search workshops</a><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('customer/bookings.php')) ?>">Open bookings</a></div>
        <?php endif; ?>
      </section>
    </div>
    <div class="col-lg-5">
      <section class="form-card h-100" aria-labelledby="accountSummaryHeading"><div class="small text-secondary">Account summary</div><h2 class="h4 fw-bold mt-1" id="accountSummaryHeading"><?= $subscription ? e($subscription['plan_name']) : 'Standard account' ?></h2>
        <?php if ($subscription): ?><p class="mb-2"><strong><?= e($subscription['discount_percentage']) ?>% service discount</strong> active until <?= e(human_date($subscription['ends_at'])) ?>.</p><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('customer/subscriptions.php')) ?>">Manage subscription</a><?php else: ?><p class="text-secondary">Review optional plans and benefits, or continue using the standard account.</p><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('customer/subscriptions.php')) ?>">View plans</a><?php endif; ?>
        <div class="border-top mt-4 pt-3"><div class="small text-secondary">Total successful payments</div><strong class="fs-4"><?= e(money($stats['payments'])) ?></strong></div>
      </section>
    </div>
  </div>

  <section class="mb-4" aria-labelledby="quickActionsHeading"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0" id="quickActionsHeading">Continue your journey</h2></div><div class="row g-3">
    <?php foreach ([
      ['bi-car-front','My vehicles','Add or update the vehicle used for appointments.','customer/vehicles.php'],
      ['bi-calendar-check','Bookings & requests','Track every submitted appointment in one place.','customer/bookings.php'],
      ['bi-credit-card','Payments','Pay approved appointments and open all receipts.','customer/payments.php'],
      ['bi-star','Reviews','Review completed workshop services.','customer/reviews.php'],
    ] as [$icon,$title,$copy,$path]): ?><div class="col-xl-3 col-md-6"><a class="quick-action" href="<?= e(url($path)) ?>"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><strong class="d-block"><?= e($title) ?></strong><small class="text-secondary"><?= e($copy) ?></small></span></a></div><?php endforeach; ?>
  </div></section>

  <section class="table-card" aria-labelledby="recentActivityHeading">
    <div class="table-card-header"><div><h2 class="h5 fw-bold mb-0" id="recentActivityHeading">Recent appointment activity</h2><div class="small text-secondary">Live workshop requests and DH-managed bookings are combined here.</div></div><a href="<?= e(url('customer/bookings.php')) ?>">View all</a></div>
    <?php if (!$recentActivity): ?>
      <div class="empty-state border-0 rounded-0"><i class="bi bi-calendar2" aria-hidden="true"></i><h3 class="h5 mt-2">No appointment activity yet</h3><p class="text-secondary">Search for a workshop and submit your first appointment request.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('search.php')) ?>">Find a workshop</a></div>
    <?php else: ?>
    <div class="table-responsive"><table class="table"><caption class="visually-hidden">Recent appointment activity</caption><thead><tr><th scope="col">Reference</th><th scope="col">Type</th><th scope="col">Workshop</th><th scope="col">Vehicle &amp; service</th><th scope="col">Preferred appointment</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
      <?php foreach ($recentActivity as $activity):
        $item = $activity['data'];
        $requestPaid = $activity['type'] === 'request' && ($item['payment_status'] ?? null) === 'Paid';
        $statusValue = $requestPaid ? 'Paid' : $item['status'];
        $reviewReady = $item['status'] === 'Completed' && empty($item['review_id']);
      ?><tr><td class="fw-bold"><?= e($item['reference']) ?></td><td><span class="source-label"><i class="bi <?= $activity['type'] === 'managed' ? 'bi-building-check' : 'bi-google' ?>" aria-hidden="true"></i><?= $activity['type'] === 'managed' ? 'Managed' : 'Live request' ?></span></td><td><?= e($item['workshop_name']) ?></td><td><?= e($item['plate_number']) ?><div class="small text-secondary"><?= e($item['service_name']) ?></div></td><td><?= e(human_date($item['preferred_date'])) ?><div class="small text-secondary"><?= e(human_date($item['preferred_time'], 'g:i A')) ?></div></td><td><span class="badge text-bg-<?= e(badge_class($statusValue)) ?>"><i class="bi <?= e(status_icon($statusValue)) ?>" aria-hidden="true"></i><?= e($activity['type'] === 'request' ? external_request_status_label($item['status'], $item['payment_status'] ?? null) : $item['status']) ?></span></td><td><?php if ($reviewReady): ?><a class="btn btn-sm btn-brand rounded-pill" href="<?= e($activity['type'] === 'managed' ? url('customer/reviews.php?booking_id=' . (int)$item['id']) : url('customer/reviews.php?request_id=' . (int)$item['id'])) ?>"><i class="bi bi-star-fill" aria-hidden="true"></i> Review</a><?php elseif ($activity['type'] === 'request' && external_request_payment_due($item)): ?><a class="btn btn-sm btn-brand rounded-pill" href="<?= e(url('customer/external-payment-create.php?request_id=' . (int)$item['id'])) ?>">Pay</a><?php elseif ($requestPaid): ?><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('external-receipt.php?id=' . (int)$item['payment_id'])) ?>">Receipt</a><?php else: ?><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e($activity['type'] === 'managed' ? url('customer/booking-view.php?id=' . $item['id']) : url('customer/bookings.php?view=requests')) ?>">View</a><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
