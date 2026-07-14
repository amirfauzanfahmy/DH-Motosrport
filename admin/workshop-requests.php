<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');
require_role('admin');

if (request_method('POST')) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $newStatus = post_string('status');
    $remarks = post_string('admin_remarks');
    $quotedPriceRaw = post_string('quoted_price');
    $quotedPrice = $quotedPriceRaw === '' ? null : (float)$quotedPriceRaw;

    $request = $id > 0 ? fetch_one(
        "SELECT r.*,p.id payment_id,p.status payment_status
         FROM external_booking_requests r
         LEFT JOIN external_request_payments p ON p.external_request_id=r.id
         WHERE r.id=?",
        [$id]
    ) : null;

    $errors = [];
    if (!$request || !in_array($newStatus, EXTERNAL_BOOKING_STATUSES, true)) {
        $errors[] = 'The request update was invalid.';
    } else {
        $isPaid = ($request['payment_status'] ?? null) === 'Paid';
        if ($newStatus === 'Confirmed') {
            if (!in_array($request['status'], ['Contacted', 'Confirmed'], true)) {
                $errors[] = 'Contact the workshop first before approving this request.';
            }
            if ($quotedPrice === null || $quotedPrice <= 0 || $quotedPrice > 999999.99) {
                $errors[] = 'Enter the workshop-approved service amount before requesting payment.';
            }
        }
        if ($newStatus === 'Completed' && !$isPaid) {
            $errors[] = 'The customer must complete payment before this request can be marked completed.';
        }
        if ($isPaid && in_array($newStatus, ['Rejected', 'Cancelled'], true)) {
            $errors[] = 'A paid request cannot be rejected or cancelled from this screen. Handle any refund before changing the service outcome.';
        }
    }

    if ($errors) {
        foreach ($errors as $error) flash('danger', $error);
    } else {
        $priceToSave = in_array($newStatus, ['Confirmed', 'Completed'], true)
            ? $quotedPrice
            : ($request['quoted_price'] !== null ? (float)$request['quoted_price'] : null);
        query(
            'UPDATE external_booking_requests SET status=?,quoted_price=?,admin_remarks=? WHERE id=?',
            [$newStatus, $priceToSave, $remarks ?: null, $id]
        );
        $message = $newStatus === 'Confirmed'
            ? 'Request approved. The customer has been asked to pay the approved amount.'
            : 'Workshop request updated.';
        flash('success', $message);
    }
    redirect('admin/workshop-requests.php');
}

$activeStatuses = ['Pending', 'Contacted', 'Confirmed'];
$status = get_string('status');
$focus = max(0, (int)($_GET['focus'] ?? 0));
$where = "r.status IN ('Pending','Contacted','Confirmed')";
$params = [];
if ($status !== '' && in_array($status, $activeStatuses, true)) {
    $where .= ' AND r.status=?';
    $params[] = $status;
} else {
    $status = '';
}
if ($focus > 0) {
    $where .= ' AND r.id=?';
    $params[] = $focus;
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;
$total = (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests r WHERE {$where}", $params)['c'] ?? 0);
$requests = fetch_all(
    "SELECT r.*,u.name customer_name,u.email customer_email,u.phone customer_phone,
            s.name service_name,v.plate_number,mk.name make_name,md.name model_name,v.custom_make,v.custom_model,
            p.id payment_id,p.payment_reference,p.receipt_number,p.total_paid,p.status payment_status,p.paid_at
     FROM external_booking_requests r
     JOIN users u ON u.id=r.user_id
     JOIN services s ON s.id=r.service_id
     JOIN vehicles v ON v.id=r.vehicle_id
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     LEFT JOIN external_request_payments p ON p.external_request_id=r.id
     WHERE {$where}
     ORDER BY FIELD(r.status,'Pending','Contacted','Confirmed'),r.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);
foreach ($requests as &$request) $request['place'] = google_place_details($request['google_place_id']);
unset($request);

$statusLabels = [
    'Pending' => 'Pending — review request',
    'Contacted' => 'Contacted — awaiting workshop approval',
    'Confirmed' => 'Approved — request customer payment',
    'Rejected' => 'Rejected',
    'Cancelled' => 'Cancelled',
    'Completed' => 'Completed — service finished',
];
$pageTitle = 'Live Workshop Requests | Admin';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
  <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div><h1 class="section-title mb-1">Active workshop requests</h1><p class="text-secondary mb-0">Only unfinished live-workshop processes appear here. Completed, rejected and cancelled orders remain available in the unified Bookings page and reports.</p></div>
    <div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('admin/bookings.php?source=live')) ?>">View all live orders</a><a class="btn btn-outline-dark rounded-pill" href="<?= e(url('search.php')) ?>">Open public search</a></div>
  </div>
  <div class="alert alert-warning"><strong>Required workflow:</strong> Contact the workshop first. After the workshop agrees to the date and amount, select <strong>Approved — request customer payment</strong> and enter the approved amount. Completion is blocked until payment is recorded.</div>
  <form class="form-card mb-4" method="get"><div class="row g-2 align-items-end"><div class="col-md-4"><label class="form-label" for="status">Active stage</label><select name="status" id="status" class="form-select"><option value="">All unfinished stages</option><?php foreach($activeStatuses as $item): ?><option value="<?= e($item) ?>" <?= $status===$item?'selected':'' ?>><?= e($statusLabels[$item] ?? $item) ?></option><?php endforeach; ?></select></div><div class="col-md-auto"><button class="btn btn-outline-brand">Filter</button></div><?php if($status || $focus): ?><div class="col-md-auto"><a class="btn btn-outline-secondary" href="<?= e(url('admin/workshop-requests.php')) ?>">Clear</a></div><?php endif; ?></div></form>

  <?php if(!$requests): ?><div class="empty-state"><i class="bi bi-inbox"></i><h2 class="h4 mt-3">No unfinished workshop requests</h2><p class="text-secondary">All active requests are handled, or no request matches this filter. Completed and closed orders are available under Bookings.</p></div><?php endif; ?>
  <div class="row g-4">
  <?php foreach($requests as $request):
      $place=$request['place'];
      $vehicleName=trim(vehicle_make_name($request).' '.vehicle_model_name($request));
      $isPaid=($request['payment_status'] ?? null)==='Paid';
      $displayStatus=external_request_status_label($request['status'],$request['payment_status'] ?? null);
  ?>
    <div class="col-12"><article class="form-card google-content-block <?= external_request_payment_due($request) ? 'payment-required-card' : '' ?>"><div class="row g-4">
      <div class="col-lg-7">
        <div class="d-flex justify-content-between gap-3 align-items-start"><div><div class="small text-secondary"><?= e($request['request_reference']) ?></div><h2 class="h5 fw-bold mb-1"><?= e($place['name'] ?? 'Workshop details temporarily unavailable') ?></h2><?php if($place): ?><div class="small text-secondary"><?= e($place['address']) ?></div><?php endif; ?></div><span class="badge text-bg-<?= badge_class($isPaid ? 'Paid' : $request['status']) ?>"><i class="bi <?= e(status_icon($isPaid ? 'Paid' : $request['status'])) ?>" aria-hidden="true"></i><?= e($displayStatus) ?></span></div>
        <div class="row g-3 mt-2"><div class="col-md-6"><div class="small text-secondary">Customer</div><strong><?= e($request['customer_name']) ?></strong><div><?= e($request['customer_email']) ?></div><div><?= e($request['customer_phone']) ?></div></div><div class="col-md-6"><div class="small text-secondary">Vehicle</div><strong><?= e($request['plate_number']) ?></strong><div><?= e($vehicleName) ?></div></div><div class="col-md-6"><div class="small text-secondary">Service</div><strong><?= e($request['service_name']) ?></strong></div><div class="col-md-6"><div class="small text-secondary">Preferred appointment</div><strong><?= e(date('j M Y',strtotime($request['preferred_date'])).' · '.date('g:i A',strtotime($request['preferred_time']))) ?></strong></div></div>
        <?php if($request['problem_description']): ?><div class="mt-3"><div class="small text-secondary">Problem details</div><p class="mb-0"><?= nl2br(e($request['problem_description'])) ?></p></div><?php endif; ?>
        <div class="workflow-callout mt-3">
          <?php if($request['status']==='Pending'): ?><strong>Next step: contact the workshop.</strong><div class="small text-secondary">Confirm the workshop can accept the requested service, date and time.</div>
          <?php elseif($request['status']==='Contacted'): ?><strong>Next step: obtain workshop approval and quotation.</strong><div class="small text-secondary">Enter the approved amount and change the status to Approved — request customer payment.</div>
          <?php elseif(external_request_payment_due($request)): ?><strong>Waiting for customer payment: <?= money($request['quoted_price']) ?>.</strong><div class="small text-secondary">The customer can now pay from Bookings or Payments.</div>
          <?php elseif($isPaid && $request['status']!=='Completed'): ?><strong>Payment received: <?= money($request['total_paid']) ?>.</strong><div class="small text-secondary">The appointment is confirmed. After the service is finished, mark the request Completed.</div>
          <?php elseif($request['status']==='Completed'): ?><strong>Workflow completed.</strong><div class="small text-secondary">The customer payment and appointment request remain available in the records.</div>
          <?php else: ?><strong>Request closed.</strong><div class="small text-secondary">Review the remarks for the final outcome.</div><?php endif; ?>
        </div>
        <div class="d-flex gap-2 flex-wrap mt-3"><?php if($place): ?><a class="btn btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e(safe_external_url($place['maps_url'],google_maps_fallback_url($request['google_place_id']))) ?>"><i class="bi bi-map"></i> Google Maps</a><?php if($place['phone']): ?><a class="btn btn-outline-dark rounded-pill" href="tel:<?= e(preg_replace('/[^0-9+]/','',$place['phone'])) ?>"><i class="bi bi-telephone"></i> Call workshop</a><?php endif; ?><?php endif; ?><?php if($isPaid): ?><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('external-receipt.php?id='.(int)$request['payment_id'])) ?>"><i class="bi bi-receipt"></i> Payment receipt</a><?php endif; ?></div>
        <?php if($place): ?><div class="google-results-attribution mt-3"><?= google_attribution_html($place['attributions']) ?></div><?php endif; ?>
      </div>
      <div class="col-lg-5"><form method="post" class="border rounded-4 p-3 bg-light" data-submit-once><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$request['id'] ?>">
        <label class="form-label" for="status_<?= (int)$request['id'] ?>">Request status</label>
        <select class="form-select" name="status" id="status_<?= (int)$request['id'] ?>"><?php foreach(EXTERNAL_BOOKING_STATUSES as $item): ?><option value="<?= e($item) ?>" <?= $request['status']===$item?'selected':'' ?>><?= e($statusLabels[$item] ?? $item) ?></option><?php endforeach; ?></select>
        <label class="form-label mt-3" for="price_<?= (int)$request['id'] ?>">Workshop-approved amount (RM)</label>
        <input class="form-control" type="number" min="0.01" max="999999.99" step="0.01" name="quoted_price" id="price_<?= (int)$request['id'] ?>" value="<?= $request['quoted_price']!==null ? e(number_format((float)$request['quoted_price'],2,'.','')) : '' ?>" placeholder="e.g. 180.00" <?= $isPaid ? 'readonly' : '' ?>>
        <div class="form-text">Required when approving the request for customer payment.</div>
        <label class="form-label mt-3" for="remarks_<?= (int)$request['id'] ?>">Customer update / admin remarks</label><textarea class="form-control" rows="4" maxlength="2000" name="admin_remarks" id="remarks_<?= (int)$request['id'] ?>"><?= e($request['admin_remarks']) ?></textarea>
        <?php if($isPaid): ?><div class="alert alert-success mt-3 mb-0"><strong>Paid:</strong> <?= money($request['total_paid']) ?><br><span class="small"><?= e($request['payment_reference']) ?> · <?= e(human_date($request['paid_at'],'j M Y, g:i A')) ?></span></div><?php endif; ?>
        <button class="btn btn-brand rounded-pill w-100 mt-3">Save request</button>
      </form></div>
    </div></article></div>
  <?php endforeach; ?>
  </div>
  <div class="mt-4"><?= pagination($total,$page,$perPage,'admin/workshop-requests.php',['status'=>$status,'focus'=>$focus ?: null]) ?></div>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
