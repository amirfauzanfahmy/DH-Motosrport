<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');
require_role('customer');

$uid = (int)user()['id'];

if (request_method('POST')) {
    verify_csrf();
    $action = post_string('action');
    if ($action === 'cancel_request') {
        $requestId = (int)($_POST['request_id'] ?? 0);
        $request = fetch_one('SELECT id,status FROM external_booking_requests WHERE id=? AND user_id=?', [$requestId, $uid]);
        if ($request && in_array($request['status'], ['Pending', 'Contacted'], true)) {
            query("UPDATE external_booking_requests SET status='Cancelled' WHERE id=? AND user_id=?", [$requestId, $uid]);
            flash('success', 'Workshop appointment request cancelled.');
        } else {
            flash('warning', 'This request can no longer be cancelled.');
        }
        redirect('customer/bookings.php?view=requests');
    }
}

$view = get_string('view', 'all');
if (!in_array($view, ['all', 'requests', 'managed'], true)) $view = 'all';
$status = get_string('status');
$terminalStatuses = ['Completed', 'Rejected', 'Cancelled'];
$managedActiveStatuses = array_values(array_diff(BOOKING_STATUSES, $terminalStatuses));
$externalActiveStatuses = array_values(array_diff(EXTERNAL_BOOKING_STATUSES, $terminalStatuses));
$allStatuses = array_values(array_unique(array_merge($managedActiveStatuses, $externalActiveStatuses)));
if ($status !== '' && !in_array($status, $allStatuses, true)) $status = '';

$counts = [
    'managed' => (int)(fetch_one("SELECT COUNT(*) c FROM bookings WHERE user_id=? AND status NOT IN ('Completed','Rejected','Cancelled')", [$uid])['c'] ?? 0),
    'requests' => (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests WHERE user_id=? AND status NOT IN ('Completed','Rejected','Cancelled')", [$uid])['c'] ?? 0),
    'active_requests' => (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests WHERE user_id=? AND status IN ('Pending','Contacted','Confirmed')", [$uid])['c'] ?? 0),
    'payment_needed' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid' WHERE b.user_id=? AND b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests r LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id AND ep.status='Paid' WHERE r.user_id=? AND r.status='Confirmed' AND r.quoted_price>0 AND ep.id IS NULL) c", [$uid, $uid])['c'] ?? 0),
    'review_ready' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN reviews rv ON rv.booking_id=b.id WHERE b.user_id=? AND b.status='Completed' AND rv.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests er LEFT JOIN external_request_reviews erv ON erv.external_request_id=er.id WHERE er.user_id=? AND er.status='Completed' AND erv.id IS NULL) c", [$uid, $uid])['c'] ?? 0),
];
$counts['all'] = $counts['managed'] + $counts['requests'];

$page = max(1, (int)($_GET['page'] ?? 1));
$managedFilteredTotal = 0;
$requestFilteredTotal = 0;

$managedBookings = [];
if ($view !== 'requests') {
    $managedWhere = "b.user_id=? AND b.status NOT IN ('Completed','Rejected','Cancelled')";
    $managedParams = [$uid];
    if ($status !== '' && in_array($status, $managedActiveStatuses, true)) {
        $managedWhere .= ' AND b.status=?';
        $managedParams[] = $status;
    } elseif ($status !== '' && !in_array($status, $managedActiveStatuses, true)) {
        $managedWhere .= ' AND 1=0';
    }

    $managedFilteredTotal = (int)(fetch_one("SELECT COUNT(*) c FROM bookings b WHERE {$managedWhere}", $managedParams)['c'] ?? 0);
    $managedPerPage = $view === 'managed' ? 10 : 5;
    $managedOffset = $view === 'managed' ? ($page - 1) * $managedPerPage : 0;
    $managedBookings = fetch_all(
        "SELECT b.*,w.name workshop_name,s.name service_name,v.plate_number,
                p.id payment_id,p.status payment_status,r.id review_id
         FROM bookings b
         JOIN workshops w ON w.id=b.workshop_id
         JOIN services s ON s.id=b.service_id
         JOIN vehicles v ON v.id=b.vehicle_id
         LEFT JOIN payments p ON p.booking_id=b.id
         LEFT JOIN reviews r ON r.booking_id=b.id
         WHERE {$managedWhere}
         ORDER BY b.created_at DESC
         LIMIT {$managedPerPage} OFFSET {$managedOffset}",
        $managedParams
    );
}

$workshopRequests = [];
if ($view !== 'managed') {
    $requestWhere = "r.user_id=? AND r.status NOT IN ('Completed','Rejected','Cancelled')";
    $requestParams = [$uid];
    if ($status !== '' && in_array($status, $externalActiveStatuses, true)) {
        $requestWhere .= ' AND r.status=?';
        $requestParams[] = $status;
    } elseif ($status !== '' && !in_array($status, $externalActiveStatuses, true)) {
        $requestWhere .= ' AND 1=0';
    }

    $requestFilteredTotal = (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests r WHERE {$requestWhere}", $requestParams)['c'] ?? 0);
    $requestPerPage = $view === 'requests' ? 8 : 4;
    $requestOffset = $view === 'requests' ? ($page - 1) * $requestPerPage : 0;
    $workshopRequests = fetch_all(
        "SELECT r.*,s.name service_name,v.plate_number,mk.name make_name,md.name model_name,
                v.custom_make,v.custom_model,
                ep.id payment_id,ep.status payment_status,ep.total_paid,ep.paid_at
         FROM external_booking_requests r
         JOIN services s ON s.id=r.service_id
         JOIN vehicles v ON v.id=r.vehicle_id
         JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
         LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
         LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id
         WHERE {$requestWhere}
         ORDER BY r.created_at DESC
         LIMIT {$requestPerPage} OFFSET {$requestOffset}",
        $requestParams
    );
    foreach ($workshopRequests as &$request) {
        $request['place'] = google_place_details($request['google_place_id']);
    }
    unset($request);
}

$pageTitle = 'Bookings & Workshop Requests | DH Motorsport';
$pageDescription = 'Track live workshop requests and DH-managed bookings from one customer page.';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <header class="page-header">
        <div class="page-header-copy">
            <span class="section-kicker">Customer journey</span>
            <h1 class="section-title mt-2 mb-1">Bookings &amp; workshop requests</h1>
            <p class="text-secondary mb-0">Only active and unfinished appointment processes are shown here. Completed services move to Reviews and Payments.</p>
        </div>
        <a href="<?= e(url('search.php')) ?>" class="btn btn-brand rounded-pill"><i class="bi bi-search" aria-hidden="true"></i> Find a workshop</a>
    </header>

    <?php if (get_string('created') === '1'): ?>
      <div class="alert alert-success app-alert" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Your appointment request was submitted and is now shown below. Follow its status here.</div>
    <?php endif; ?>

    <?php if ($counts['review_ready'] > 0): ?>
      <div class="alert alert-warning attention-card d-flex justify-content-between align-items-center flex-wrap gap-3" role="status">
        <div><strong><i class="bi bi-star-fill me-1" aria-hidden="true"></i> Service completed — tell us how it went</strong><div class="small">You have <?= (int)$counts['review_ready'] ?> completed service<?= $counts['review_ready'] === 1 ? '' : 's' ?> ready for review.</div></div>
        <a class="btn btn-dark rounded-pill" href="<?= e(url('customer/reviews.php')) ?>">Write review</a>
      </div>
    <?php endif; ?>

    <nav class="customer-flow mb-4" aria-label="Service journey">
      <a href="<?= e(url('customer/vehicles.php')) ?>"><span>1</span><i class="bi bi-car-front" aria-hidden="true"></i><strong>Vehicle</strong><small>Save your car</small></a>
      <a href="<?= e(url('search.php')) ?>"><span>2</span><i class="bi bi-search" aria-hidden="true"></i><strong>Find</strong><small>Choose workshop</small></a>
      <a class="is-current" aria-current="step" href="<?= e(url('customer/bookings.php')) ?>"><span>3</span><i class="bi bi-calendar-check" aria-hidden="true"></i><strong>Track</strong><small>Requests &amp; bookings</small></a>
      <a href="<?= e(url('customer/payments.php')) ?>"><span>4</span><i class="bi bi-credit-card" aria-hidden="true"></i><strong>Pay</strong><small>Approved appointments</small></a>
      <a href="<?= e(url('customer/reviews.php')) ?>"><span>5</span><i class="bi bi-star" aria-hidden="true"></i><strong>Review</strong><small>After completion</small></a>
    </nav>

    <div class="row g-3 mb-4">
      <?php foreach ([
        ['Active activity', $counts['all'], 'bi-collection', 'customer/bookings.php', $view === 'all'],
        ['Live requests', $counts['requests'], 'bi-google', 'customer/bookings.php?view=requests', $view === 'requests'],
        ['Managed bookings', $counts['managed'], 'bi-building-check', 'customer/bookings.php?view=managed', $view === 'managed'],
        ['Payment needed', $counts['payment_needed'], 'bi-wallet2', 'customer/payments.php', false],
      ] as [$label,$value,$icon,$targetPath,$active]): ?>
      <div class="col-xl-3 col-sm-6"><a class="stat-card d-block text-dark <?= $active ? 'is-active-filter' : '' ?>" href="<?= e(url($targetPath)) ?>"><div class="d-flex justify-content-between align-items-start"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= (int)$value ?></div></div><span class="feature-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span></div></a></div>
      <?php endforeach; ?>
    </div>

    <div class="booking-view-tabs mb-4" role="navigation" aria-label="Booking type">
      <a class="<?= $view === 'all' ? 'active' : '' ?>" href="<?= e(url('customer/bookings.php')) ?>">All <span><?= (int)$counts['all'] ?></span></a>
      <a class="<?= $view === 'requests' ? 'active' : '' ?>" href="<?= e(url('customer/bookings.php?view=requests')) ?>">Live workshop requests <span><?= (int)$counts['requests'] ?></span></a>
      <a class="<?= $view === 'managed' ? 'active' : '' ?>" href="<?= e(url('customer/bookings.php?view=managed')) ?>">DH-managed bookings <span><?= (int)$counts['managed'] ?></span></a>
    </div>

    <form method="get" class="form-card filter-toolbar mb-4" data-no-overlay="true">
      <input type="hidden" name="view" value="<?= e($view) ?>">
      <div class="row g-3 align-items-end">
        <div class="col-sm-8 col-md-5">
          <label class="form-label" for="booking_status">Filter by status</label>
          <select id="booking_status" name="status" class="form-select">
            <option value="">All statuses</option>
            <?php foreach ($allStatuses as $item): ?><option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e($item === 'Confirmed' ? 'Approved / Confirmed' : $item) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-auto d-flex gap-2">
          <button class="btn btn-outline-brand" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filter</button>
          <?php if ($status !== ''): ?><a class="btn btn-outline-secondary" href="<?= e(url('customer/bookings.php?view=' . $view)) ?>">Clear</a><?php endif; ?>
        </div>
      </div>
    </form>

    <?php if ($view !== 'managed'): ?>
      <section class="mb-5" aria-labelledby="liveRequestsHeading">
        <div class="section-heading-row"><div><span class="section-kicker">Live Google listings</span><h2 class="h4 fw-bold mt-2 mb-1" id="liveRequestsHeading">Workshop appointment requests</h2><p class="text-secondary mb-0">Only unfinished requests are shown. After completion, the service moves to Reviews and its receipt remains under Payments.</p></div></div>
        <?php if (!$workshopRequests): ?>
          <div class="empty-state mt-3"><i class="bi bi-google" aria-hidden="true"></i><h3 class="h4 mt-3">No active live workshop requests<?= $status !== '' ? ' with this status' : '' ?></h3><p class="text-secondary">Search a Malaysian location, choose a workshop and submit a preferred appointment time.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('search.php')) ?>">Find live workshops</a></div>
        <?php else: ?>
          <div class="row g-4 mt-1">
          <?php foreach ($workshopRequests as $request):
            $place = $request['place'];
            $vehicleName = trim(vehicle_make_name($request) . ' ' . vehicle_model_name($request));
            $mapsUrl = $place ? safe_external_url($place['maps_url'], google_maps_fallback_url($request['google_place_id'])) : google_maps_fallback_url($request['google_place_id']);
            $isPaid = ($request['payment_status'] ?? null) === 'Paid';
            $nextMessage = match ($request['status']) {
              'Pending' => 'Waiting for the administrator to review the request and contact the workshop.',
              'Contacted' => 'The workshop has been contacted. Wait for its approval and confirmed quotation.',
              'Confirmed' => $isPaid
                  ? 'Payment is complete and your appointment is confirmed. Attend the workshop at the agreed time.'
                  : 'The workshop approved your request. Complete payment to confirm the appointment.',
              'Completed' => 'The service has been marked completed. Keep your receipt for your records.',
              'Rejected' => 'The request was not accepted. Search for another workshop when ready.',
              'Cancelled' => 'You cancelled this request.',
              default => 'Check the latest request update below.',
            };
            $statusValue = $isPaid ? 'Paid' : $request['status'];
          ?>
            <div class="col-xl-6"><article class="feature-card google-content-block booking-request-card <?= $request['status'] === 'Confirmed' ? 'is-confirmed' : '' ?> <?= external_request_payment_due($request) ? 'payment-required-card' : '' ?>">
              <div class="d-flex justify-content-between gap-3 align-items-start"><div><div class="small text-secondary"><?= e($request['request_reference']) ?> · Live request</div><h3 class="h5 fw-bold mb-1"><?= e($place['name'] ?? 'Workshop details temporarily unavailable') ?></h3><?php if ($place): ?><div class="small text-secondary"><?= e($place['address']) ?></div><?php endif; ?></div><span class="badge text-bg-<?= e(badge_class($statusValue)) ?>"><i class="bi <?= e(status_icon($statusValue)) ?>" aria-hidden="true"></i><?= e(external_request_status_label($request['status'], $request['payment_status'] ?? null)) ?></span></div>
              <div class="row g-3 mt-2"><div class="col-sm-6"><div class="small text-secondary">Vehicle</div><strong><?= e($request['plate_number'] . ' — ' . $vehicleName) ?></strong></div><div class="col-sm-6"><div class="small text-secondary">Service</div><strong><?= e($request['service_name']) ?></strong></div><div class="col-sm-6"><div class="small text-secondary">Preferred appointment</div><strong><?= e(human_date($request['preferred_date']) . ' · ' . human_date($request['preferred_time'], 'g:i A')) ?></strong></div><div class="col-sm-6"><div class="small text-secondary">Submitted</div><strong><?= e(human_date($request['created_at'], 'j M Y, g:i A')) ?></strong></div></div>
              <?php if ($request['quoted_price'] !== null): ?><div class="summary-panel mt-3"><div><span>Workshop-approved amount</span><strong><?= money($request['quoted_price']) ?></strong></div><div><span>Payment</span><strong><?= $isPaid ? 'Paid ' . money($request['total_paid']) : 'Required' ?></strong></div></div><?php endif; ?>
              <div class="booking-next-step mt-3"><i class="bi bi-arrow-right-circle" aria-hidden="true"></i><div><strong>Next step</strong><span><?= e($nextMessage) ?></span></div></div>
              <?php if ($request['admin_remarks']): ?><div class="alert alert-light border mt-3 mb-0"><strong>Latest update:</strong> <?= e($request['admin_remarks']) ?></div><?php endif; ?>
              <div class="d-flex flex-wrap gap-2 mt-3">
                <?php if (external_request_payment_due($request)): ?><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/external-payment-create.php?request_id=' . (int)$request['id'])) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i> Pay now</a><?php elseif ($isPaid): ?><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('external-receipt.php?id=' . (int)$request['payment_id'])) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> Receipt</a><?php endif; ?>
                <?php if ($place): ?><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('google-workshop.php?' . http_build_query(['place_id'=>$request['google_place_id'],'service_id'=>$request['service_id']]))) ?>">View workshop</a><?php endif; ?>
                <a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e($mapsUrl) ?>"><i class="bi bi-map" aria-hidden="true"></i> Google Maps</a>
                <?php if ($place && $place['phone']): ?><a class="btn btn-outline-dark rounded-pill" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $place['phone'])) ?>"><i class="bi bi-telephone" aria-hidden="true"></i> Call</a><?php endif; ?>
                <?php if (in_array($request['status'], ['Pending','Contacted'], true)): ?><form method="post" class="m-0" data-submit-once><?= csrf_field() ?><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><button class="btn btn-outline-danger rounded-pill" type="submit" data-confirm="Cancel this workshop request?">Cancel request</button></form><?php endif; ?>
              </div>
              <?php if ($place): ?><div class="google-results-attribution mt-3"><?= google_attribution_html($place['attributions']) ?></div><?php endif; ?>
            </article></div>
          <?php endforeach; ?>
          </div>
          <?php if ($view === 'requests'): ?><div class="mt-4"><?= pagination($requestFilteredTotal, $page, $requestPerPage, 'customer/bookings.php', ['view'=>'requests','status'=>$status]) ?></div><?php elseif ($requestFilteredTotal > count($workshopRequests)): ?><div class="mt-3"><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('customer/bookings.php?view=requests')) ?>">View all live requests</a></div><?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($view !== 'requests'): ?>
      <section aria-labelledby="managedBookingsHeading">
        <div class="section-heading-row"><div><span class="section-kicker">DH Motorsport managed</span><h2 class="h4 fw-bold mt-2 mb-1" id="managedBookingsHeading">Managed bookings</h2><p class="text-secondary mb-0">Only unfinished managed bookings are shown here. Completed services are moved to Reviews and Payments.</p></div></div>
        <?php if (!$managedBookings): ?>
          <div class="empty-state mt-3"><i class="bi bi-calendar2-check" aria-hidden="true"></i><h3 class="h4 mt-3">No active managed bookings<?= $status !== '' ? ' with this status' : '' ?></h3><p class="text-secondary">Database-managed workshop bookings will appear here with payment and review actions.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('search.php')) ?>">Find workshops</a></div>
        <?php else: ?>
        <div class="table-card mt-3"><div class="table-responsive"><table class="table align-middle">
          <caption class="visually-hidden">Your DH Motorsport managed bookings</caption>
          <thead><tr><th scope="col">Reference</th><th scope="col">Workshop &amp; service</th><th scope="col">Vehicle</th><th scope="col">Appointment</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col">Next action</th></tr></thead>
          <tbody>
          <?php foreach ($managedBookings as $booking):
            $canPay = in_array($booking['status'], ['Approved','In Progress','Ready for Collection'], true) && !$booking['payment_id'];
            $canReview = $booking['status'] === 'Completed' && !$booking['review_id'];
          ?>
            <tr>
              <td><a class="fw-bold text-nowrap" href="<?= e(url('customer/booking-view.php?id=' . $booking['id'])) ?>"><?= e($booking['booking_reference']) ?></a><div class="small text-secondary">Managed booking</div></td>
              <td><strong><?= e($booking['workshop_name']) ?></strong><div class="small text-secondary"><?= e($booking['service_name']) ?></div></td>
              <td class="text-nowrap"><?= e($booking['plate_number']) ?></td>
              <td class="text-nowrap"><?= e(human_date($booking['preferred_date'])) ?><div class="small text-secondary"><?= e(human_date($booking['preferred_time'], 'g:i A')) ?></div></td>
              <td><span class="badge text-bg-<?= e(badge_class($booking['status'])) ?>"><i class="bi <?= e(status_icon($booking['status'])) ?>" aria-hidden="true"></i><?= e($booking['status']) ?></span></td>
              <td><?php if ($booking['payment_status']): ?><span class="badge text-bg-<?= e(badge_class($booking['payment_status'])) ?>"><?= e($booking['payment_status']) ?></span><?php else: ?><span class="text-secondary small">Not recorded</span><?php endif; ?></td>
              <td><div class="d-flex flex-wrap gap-1"><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('customer/booking-view.php?id=' . $booking['id'])) ?>">View</a><?php if ($canPay): ?><a class="btn btn-sm btn-brand rounded-pill" href="<?= e(url('customer/payment-create.php?booking_id=' . $booking['id'])) ?>">Pay</a><?php elseif ($booking['payment_id']): ?><a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= e(url('receipt.php?id=' . $booking['payment_id'])) ?>">Receipt</a><?php endif; ?><?php if ($canReview): ?><a class="btn btn-sm btn-outline-dark rounded-pill" href="<?= e(url('customer/reviews.php?booking_id=' . $booking['id'])) ?>">Review</a><?php endif; ?></div></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div></div>
        <?php if ($view === 'managed'): ?><div class="mt-4"><?= pagination($managedFilteredTotal, $page, $managedPerPage, 'customer/bookings.php', ['view'=>'managed','status'=>$status]) ?></div><?php elseif ($managedFilteredTotal > count($managedBookings)): ?><div class="mt-3"><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('customer/bookings.php?view=managed')) ?>">View all managed bookings</a></div><?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if (!$workshopRequests && !$managedBookings): ?>
      <div class="alert alert-info mt-4" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> No activity matches the current view and status filter.</div>
    <?php endif; ?>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
