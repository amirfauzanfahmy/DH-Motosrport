<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$requestId = (int)($_GET['request_id'] ?? $_POST['request_id'] ?? 0);
$request = fetch_one(
    "SELECT r.*,s.name service_name,v.plate_number,mk.name make_name,md.name model_name,v.custom_make,v.custom_model
     FROM external_booking_requests r
     JOIN services s ON s.id=r.service_id
     JOIN vehicles v ON v.id=r.vehicle_id
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     WHERE r.id=? AND r.user_id=?",
    [$requestId, $uid]
);

if (!$request || $request['status'] !== 'Confirmed' || (float)$request['quoted_price'] <= 0) {
    http_response_code(404);
    exit('This workshop request is not available for payment.');
}
$existingPayment = fetch_one('SELECT id FROM external_request_payments WHERE external_request_id=?', [$requestId]);
if ($existingPayment) redirect('external-receipt.php?id=' . (int)$existingPayment['id']);

$active = fetch_one(
    "SELECT sp.discount_percentage
     FROM user_subscriptions us
     JOIN subscription_plans sp ON sp.id=us.subscription_plan_id
     WHERE us.user_id=? AND us.status='Active' AND us.ends_at>NOW()
     ORDER BY sp.priority_level DESC LIMIT 1",
    [$uid]
);
$amount = (float)$request['quoted_price'];
$discount = round($amount * ((float)($active['discount_percentage'] ?? 0)) / 100, 2);
$total = max(0, $amount - $discount);
$errors = [];
$method = post_string('method');
$last4Value = preg_replace('/\D/', '', post_string('card_last_four'));
$place = google_place_details($request['google_place_id']);
$workshopName = $place['name'] ?? 'Selected live workshop';

if (request_method('POST')) {
    verify_csrf();
    if (!in_array($method, ['Cash', 'Card', 'Online Banking', 'E-Wallet'], true)) $errors[] = 'Choose a payment method.';
    if ($method === 'Card' && strlen($last4Value) !== 4) $errors[] = 'Enter exactly the last four card digits.';

    if (!$errors) {
        try {
            db()->beginTransaction();
            $locked = fetch_one(
                "SELECT r.id,r.status,r.quoted_price,p.id payment_id
                 FROM external_booking_requests r
                 LEFT JOIN external_request_payments p ON p.external_request_id=r.id
                 WHERE r.id=? AND r.user_id=? FOR UPDATE",
                [$requestId, $uid]
            );
            if (!$locked || $locked['status'] !== 'Confirmed' || (float)$locked['quoted_price'] <= 0 || $locked['payment_id']) {
                throw new RuntimeException('This request is no longer available for payment.');
            }
            $reference = random_reference('XPAY');
            $receipt = random_reference('XRCP');
            query(
                "INSERT INTO external_request_payments
                 (external_request_id,user_id,payment_reference,receipt_number,method,amount,discount_amount,total_paid,status,card_last_four,transaction_note,paid_at)
                 VALUES(?,?,?,?,?,?,?,?, 'Paid',?,?,NOW())",
                [$requestId, $uid, $reference, $receipt, $method, $amount, $discount, $total, $method === 'Card' ? $last4Value : null, 'Academic demonstration payment for an independent workshop request. No live gateway was used.']
            );
            $paymentId = (int)db()->lastInsertId();
            db()->commit();
            flash('success', 'Payment recorded. Your workshop appointment is now confirmed.');
            redirect('external-receipt.php?id=' . $paymentId);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('External request payment error: ' . $exception->getMessage());
            $errors[] = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'The payment could not be recorded. Please try again.';
        }
    }
}

$pageTitle = 'Workshop Request Payment | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
  <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('customer/bookings.php?view=requests')) ?>">Bookings</a></li><li class="breadcrumb-item active" aria-current="page">Workshop request payment</li></ol></nav>
  <div class="row g-4 justify-content-center"><div class="col-xl-8">
    <div class="page-heading mb-4"><div><span class="section-kicker">Approved request</span><h1 class="section-title mt-2 mb-1">Complete payment to confirm your appointment</h1><p class="text-secondary mb-0">The administrator contacted the workshop and approved the amount shown below.</p></div></div>
    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert"><strong>Payment was not recorded.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-card payment-required-card" data-submit-once novalidate>
      <?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$requestId ?>">
      <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <strong>Demonstration only:</strong> this records an academic payment. It does not charge a bank or real card.</div>
      <div class="d-flex align-items-start gap-3 mb-4"><span class="feature-icon"><i class="bi bi-building-check" aria-hidden="true"></i></span><div><h2 class="h4 fw-bold mb-1"><?= e($workshopName) ?></h2><p class="text-secondary mb-0"><?= e($request['service_name']) ?> · <?= e($request['request_reference']) ?></p><div class="small text-secondary mt-1"><?= e(human_date($request['preferred_date']) . ' · ' . human_date($request['preferred_time'], 'g:i A')) ?></div></div></div>
      <div class="workflow-callout mb-4"><strong>What happens next?</strong><div class="small text-secondary">After payment, your request will show as <strong>Paid — Appointment Confirmed</strong>. The administrator can mark it completed after the service.</div></div>
      <div class="summary-panel mb-4" aria-label="Payment summary"><div><span>Workshop-approved amount</span><strong><?= money($amount) ?></strong></div><div><span>Subscription discount</span><strong>-<?= money($discount) ?></strong></div><div class="summary-total"><span>Total to record</span><strong><?= money($total) ?></strong></div></div>
      <div class="mb-3"><label class="form-label" for="payment_method">Payment method <?= required_mark() ?></label><select name="method" id="payment_method" class="form-select" required data-payment-method><option value="">Choose method</option><?php foreach (['Cash','Card','Online Banking','E-Wallet'] as $item): ?><option value="<?= e($item) ?>" <?= $method===$item?'selected':'' ?>><?= e($item) ?></option><?php endforeach; ?></select></div>
      <div class="mb-4 <?= $method==='Card'?'':'d-none' ?>" data-card-details><label class="form-label" for="card_last_four">Last four card digits <?= required_mark() ?></label><input id="card_last_four" name="card_last_four" maxlength="4" minlength="4" pattern="[0-9]{4}" inputmode="numeric" autocomplete="off" class="form-control" value="<?= e($last4Value) ?>" placeholder="e.g. 1234" <?= $method==='Card'?'required':'' ?>><div class="form-text">Only the final four digits are stored. Never enter a complete card number, PIN or CVV.</div></div>
      <div class="d-flex flex-wrap gap-2"><button class="btn btn-brand rounded-pill px-4" type="submit"><i class="bi bi-lock-fill" aria-hidden="true"></i> Record payment and confirm</button><a class="btn btn-outline-secondary rounded-pill" href="<?= e(url('customer/bookings.php?view=requests')) ?>">Pay later</a></div>
    </form>
  </div></div>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
