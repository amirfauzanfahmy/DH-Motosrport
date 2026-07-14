<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$from = get_string('date_from');
$to = get_string('date_to');
$status = get_string('status');
$params = [];
$where = ['1=1'];
if ($from !== '') { $where[] = 'DATE(p.paid_at)>=?'; $params[] = $from; }
if ($to !== '') { $where[] = 'DATE(p.paid_at)<=?'; $params[] = $to; }
if ($status !== '' && in_array($status, PAYMENT_STATUSES, true)) { $where[] = 'p.status=?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);

$managedPayments = fetch_all(
    "SELECT p.*,b.booking_reference reference,u.name customer_name,w.name workshop_name,s.name service_name
     FROM payments p
     JOIN bookings b ON b.id=p.booking_id
     JOIN users u ON u.id=p.user_id
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     WHERE {$whereSql}",
    $params
);
$externalPayments = fetch_all(
    "SELECT p.*,r.request_reference reference,r.google_place_id,u.name customer_name,s.name service_name
     FROM external_request_payments p
     JOIN external_booking_requests r ON r.id=p.external_request_id
     JOIN users u ON u.id=p.user_id
     JOIN services s ON s.id=r.service_id
     WHERE {$whereSql}",
    $params
);
$payments = [];
foreach ($managedPayments as $payment) {
    $payment['source'] = 'managed';
    $payment['receipt_url'] = url('receipt.php?id='.(int)$payment['id']);
    $payments[] = $payment;
}
foreach ($externalPayments as $payment) {
    $place = google_place_details($payment['google_place_id']);
    $payment['workshop_name'] = $place['name'] ?? 'Selected live workshop';
    $payment['source'] = 'external';
    $payment['receipt_url'] = url('external-receipt.php?id='.(int)$payment['id']);
    $payments[] = $payment;
}
usort($payments, static function(array $a,array $b):int {
    $aDate=strtotime((string)($a['paid_at']??$a['created_at']??''))?:0;
    $bDate=strtotime((string)($b['paid_at']??$b['created_at']??''))?:0;
    return $bDate<=>$aDate;
});
$total = array_sum(array_map(static fn(array $payment): float => $payment['status'] === 'Paid' ? (float)$payment['total_paid'] : 0.0, $payments));
$paidCount = count(array_filter($payments, static fn(array $payment): bool => $payment['status'] === 'Paid'));
$externalAwaiting = fetch_all(
    "SELECT r.id,r.request_reference,r.google_place_id,r.quoted_price,r.preferred_date,r.preferred_time,u.name customer_name,s.name service_name
     FROM external_booking_requests r
     JOIN users u ON u.id=r.user_id
     JOIN services s ON s.id=r.service_id
     LEFT JOIN external_request_payments p ON p.external_request_id=r.id AND p.status='Paid'
     WHERE r.status='Confirmed' AND r.quoted_price>0 AND p.id IS NULL
     ORDER BY r.updated_at DESC LIMIT 8"
);
foreach($externalAwaiting as &$item){$place=google_place_details($item['google_place_id']);$item['workshop_name']=$place['name']??'Selected live workshop';}
unset($item);
$pageTitle = 'Payments and Sales | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><h1 class="section-title mb-1">Payments and sales</h1><p class="text-secondary mb-0">Monitor payment-required appointments and receipts from both booking workflows.</p></div><button type="button" onclick="window.print()" class="btn btn-outline-brand rounded-pill no-print"><i class="bi bi-printer" aria-hidden="true"></i> Print report</button></div>

    <div class="row g-3 mb-4"><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-card-label">Filtered paid sales</div><div class="stat-value"><?= money($total) ?></div></div></div><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-card-label">Transactions shown</div><div class="stat-value"><?= count($payments) ?></div></div></div><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="stat-card-label">Average paid value</div><div class="stat-value"><?= money($paidCount ? $total / $paidCount : 0) ?></div></div></div><div class="col-sm-6 col-xl-3"><a class="stat-card d-block text-dark" href="<?= e(url('admin/workshop-requests.php?status=Confirmed')) ?>"><div class="stat-card-label">Live requests awaiting payment</div><div class="stat-value"><?= count($externalAwaiting) ?></div></a></div></div>

    <?php if($externalAwaiting): ?><section class="mb-4" aria-labelledby="awaitingPaymentHeading"><div class="section-heading-row"><div><span class="section-kicker">Customer action</span><h2 class="h4 fw-bold mt-2 mb-1" id="awaitingPaymentHeading">Approved live requests awaiting payment</h2><p class="text-secondary mb-0">Customers see these items in their Bookings and Payments pages.</p></div><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('admin/workshop-requests.php?status=Confirmed')) ?>">Manage requests</a></div><div class="table-card mt-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Request</th><th>Customer</th><th>Workshop &amp; service</th><th>Appointment</th><th>Amount</th><th>Status</th></tr></thead><tbody><?php foreach($externalAwaiting as $item): ?><tr><td class="fw-bold"><?= e($item['request_reference']) ?></td><td><?= e($item['customer_name']) ?></td><td><strong><?= e($item['workshop_name']) ?></strong><div class="small text-secondary"><?= e($item['service_name']) ?></div></td><td><?= e(human_date($item['preferred_date'])) ?><div class="small text-secondary"><?= e(human_date($item['preferred_time'],'g:i A')) ?></div></td><td class="fw-bold"><?= money($item['quoted_price']) ?></td><td><span class="badge text-bg-warning">Payment required</span></td></tr><?php endforeach; ?></tbody></table></div></div></section><?php endif; ?>

    <form class="form-card mb-4 no-print" method="get"><div class="row g-3 align-items-end"><div class="col-sm-6 col-lg-3"><label class="form-label" for="date_from">From date</label><input id="date_from" type="date" name="date_from" class="form-control" value="<?= e($from) ?>"></div><div class="col-sm-6 col-lg-3"><label class="form-label" for="date_to">To date</label><input id="date_to" type="date" name="date_to" class="form-control" value="<?= e($to) ?>"></div><div class="col-sm-6 col-lg-3"><label class="form-label" for="payment_status">Payment status</label><select id="payment_status" name="status" class="form-select"><option value="">All statuses</option><?php foreach (PAYMENT_STATUSES as $item): ?><option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?></select></div><div class="col-sm-auto d-flex gap-2"><button class="btn btn-outline-brand" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filters</button><?php if ($from || $to || $status): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/payments.php')) ?>">Clear</a><?php endif; ?></div></div></form>

    <?php if (!$payments): ?><div class="empty-state"><i class="bi bi-credit-card" aria-hidden="true"></i><h2 class="h4 mt-3">No payment records found</h2><p class="text-secondary">Change or clear the filters to view other transactions.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('admin/payments.php')) ?>">Clear filters</a></div><?php else: ?><div class="table-card"><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Filtered payment transactions</caption><thead><tr><th>Payment</th><th>Type</th><th>Customer</th><th>Workshop &amp; service</th><th>Method</th><th>Amount</th><th>Discount</th><th>Total</th><th>Status</th><th>Paid date</th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td><a href="<?= e($payment['receipt_url']) ?>" class="fw-bold text-nowrap"><?= e($payment['payment_reference']) ?></a><div class="small text-secondary"><?= e($payment['reference']) ?></div></td><td><span class="source-label"><i class="bi <?= $payment['source']==='external'?'bi-google':'bi-building-check' ?>" aria-hidden="true"></i><?= $payment['source']==='external'?'Live request':'Managed' ?></span></td><td><?= e($payment['customer_name']) ?></td><td><strong><?= e($payment['workshop_name']) ?></strong><div class="small text-secondary"><?= e($payment['service_name']) ?></div></td><td><?= e($payment['method']) ?></td><td><?= money($payment['amount']) ?></td><td><?= money($payment['discount_amount']) ?></td><td class="fw-bold"><?= money($payment['total_paid']) ?></td><td><span class="badge text-bg-<?= e(badge_class($payment['status'])) ?>"><?= e($payment['status']) ?></span></td><td class="text-nowrap"><?= e(human_date($payment['paid_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
