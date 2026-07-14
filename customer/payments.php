<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$managedDue = fetch_all(
    "SELECT b.id,b.booking_reference reference,b.preferred_date,b.preferred_time,
            COALESCE(b.final_price,b.estimated_price) amount,w.name workshop_name,s.name service_name
     FROM bookings b
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid'
     WHERE b.user_id=? AND b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL
     ORDER BY b.preferred_date,b.preferred_time",
    [$uid]
);
$externalDue = fetch_all(
    "SELECT r.id,r.request_reference reference,r.google_place_id,r.preferred_date,r.preferred_time,r.quoted_price amount,s.name service_name
     FROM external_booking_requests r
     JOIN services s ON s.id=r.service_id
     LEFT JOIN external_request_payments p ON p.external_request_id=r.id AND p.status='Paid'
     WHERE r.user_id=? AND r.status='Confirmed' AND r.quoted_price>0 AND p.id IS NULL
     ORDER BY r.preferred_date,r.preferred_time",
    [$uid]
);
foreach ($externalDue as &$item) {
    $place = google_place_details($item['google_place_id']);
    $item['workshop_name'] = $place['name'] ?? 'Selected live workshop';
}
unset($item);

$managedPayments = fetch_all(
    "SELECT p.*,b.booking_reference reference,w.name workshop_name,s.name service_name
     FROM payments p
     JOIN bookings b ON b.id=p.booking_id
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     WHERE p.user_id=?",
    [$uid]
);
$externalPayments = fetch_all(
    "SELECT p.*,r.request_reference reference,r.google_place_id,s.name service_name
     FROM external_request_payments p
     JOIN external_booking_requests r ON r.id=p.external_request_id
     JOIN services s ON s.id=r.service_id
     WHERE p.user_id=?",
    [$uid]
);
$payments = [];
foreach ($managedPayments as $payment) {
    $payment['source'] = 'managed';
    $payment['receipt_url'] = url('receipt.php?id=' . (int)$payment['id']);
    $payments[] = $payment;
}
foreach ($externalPayments as $payment) {
    $place = google_place_details($payment['google_place_id']);
    $payment['workshop_name'] = $place['name'] ?? 'Selected live workshop';
    $payment['source'] = 'external';
    $payment['receipt_url'] = url('external-receipt.php?id=' . (int)$payment['id']);
    $payments[] = $payment;
}
usort($payments, static function(array $a, array $b): int {
    $aDate = strtotime((string)($a['paid_at'] ?? $a['created_at'] ?? '')) ?: 0;
    $bDate = strtotime((string)($b['paid_at'] ?? $b['created_at'] ?? '')) ?: 0;
    return $bDate <=> $aDate;
});
$totalPaid = array_reduce($payments, static fn(float $carry, array $item): float => $carry + (($item['status'] ?? '') === 'Paid' ? (float)$item['total_paid'] : 0), 0.0);
$outstandingCount = count($managedDue) + count($externalDue);

$pageTitle = 'Payments and Receipts | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><span class="section-kicker">Connected account</span><h1 class="section-title mt-2 mb-1">Payments and receipts</h1><p class="text-secondary mb-0">Approved workshop requests and managed bookings that need payment appear first.</p></div><?php if ($payments): ?><div class="stat-card compact-stat"><span class="small text-secondary">Total recorded</span><strong><?= money($totalPaid) ?></strong></div><?php endif; ?></div>

    <?php if ($outstandingCount > 0): ?>
    <section class="mb-4" aria-labelledby="paymentRequiredHeading">
      <div class="section-heading-row"><div><span class="section-kicker">Action required</span><h2 class="h4 fw-bold mt-2 mb-1" id="paymentRequiredHeading"><?= $outstandingCount ?> payment<?= $outstandingCount===1?'':'s' ?> waiting</h2><p class="text-secondary mb-0">Complete payment to move the approved appointment to its next step.</p></div></div>
      <div class="row g-3 mt-1">
        <?php foreach ($externalDue as $item): ?><div class="col-xl-6"><article class="feature-card payment-required-card h-100"><div class="d-flex justify-content-between gap-3"><div><span class="source-label"><i class="bi bi-google" aria-hidden="true"></i> Live workshop request</span><h3 class="h5 fw-bold mt-2 mb-1"><?= e($item['workshop_name']) ?></h3><div class="small text-secondary"><?= e($item['service_name']) ?> · <?= e($item['reference']) ?></div></div><strong class="fs-5"><?= money($item['amount']) ?></strong></div><div class="booking-next-step mt-3"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Workshop approved</strong><span>Pay to confirm <?= e(human_date($item['preferred_date']).' at '.human_date($item['preferred_time'],'g:i A')) ?>.</span></div></div><a class="btn btn-brand rounded-pill mt-3" href="<?= e(url('customer/external-payment-create.php?request_id='.(int)$item['id'])) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i> Pay and confirm appointment</a></article></div><?php endforeach; ?>
        <?php foreach ($managedDue as $item): ?><div class="col-xl-6"><article class="feature-card payment-required-card h-100"><div class="d-flex justify-content-between gap-3"><div><span class="source-label"><i class="bi bi-building-check" aria-hidden="true"></i> DH-managed booking</span><h3 class="h5 fw-bold mt-2 mb-1"><?= e($item['workshop_name']) ?></h3><div class="small text-secondary"><?= e($item['service_name']) ?> · <?= e($item['reference']) ?></div></div><strong class="fs-5"><?= money($item['amount']) ?></strong></div><div class="booking-next-step mt-3"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Booking eligible for payment</strong><span>Continue to create the demonstration payment record.</span></div></div><a class="btn btn-brand rounded-pill mt-3" href="<?= e(url('customer/payment-create.php?booking_id='.(int)$item['id'])) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i> Pay booking</a></article></div><?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section aria-labelledby="paymentHistoryHeading">
      <div class="section-heading-row"><div><span class="section-kicker">Records</span><h2 class="h4 fw-bold mt-2 mb-1" id="paymentHistoryHeading">Payment history</h2><p class="text-secondary mb-0">Open receipts for both live workshop requests and DH-managed bookings.</p></div></div>
      <?php if (!$payments): ?>
      <div class="empty-state mt-3"><i class="bi bi-receipt" aria-hidden="true"></i><h3 class="h4 mt-3">No payment records</h3><p class="text-secondary"><?= $outstandingCount ? 'Use the payment action above to create your first receipt.' : 'An approved appointment will appear here when payment becomes available.' ?></p><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/bookings.php')) ?>">View bookings</a></div>
      <?php else: ?>
      <div class="table-card mt-3"><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Your payment records and receipts</caption><thead><tr><th scope="col">Payment reference</th><th scope="col">Type</th><th scope="col">Booking / request</th><th scope="col">Workshop &amp; service</th><th scope="col">Method</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col">Paid date</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
      <?php foreach ($payments as $payment): ?><tr><td class="fw-bold text-nowrap"><?= e($payment['payment_reference']) ?></td><td><span class="source-label"><i class="bi <?= $payment['source']==='external'?'bi-google':'bi-building-check' ?>" aria-hidden="true"></i><?= $payment['source']==='external'?'Live request':'Managed' ?></span></td><td><?= e($payment['reference']) ?></td><td><strong><?= e($payment['workshop_name']) ?></strong><div class="small text-secondary"><?= e($payment['service_name']) ?></div></td><td><?= e($payment['method']) ?></td><td class="fw-bold text-nowrap"><?= money($payment['total_paid']) ?></td><td><span class="badge text-bg-<?= e(badge_class($payment['status'])) ?>"><i class="bi <?= e(status_icon($payment['status'])) ?>" aria-hidden="true"></i><?= e($payment['status']) ?></span></td><td class="text-nowrap"><?= e(human_date($payment['paid_at'])) ?></td><td><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e($payment['receipt_url']) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> Receipt</a></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
      <?php endif; ?>
    </section>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
