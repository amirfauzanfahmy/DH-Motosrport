<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$booking = fetch_one(
    "SELECT b.*,s.name service_name,w.name workshop_name
     FROM bookings b
     JOIN services s ON s.id=b.service_id
     JOIN workshops w ON w.id=b.workshop_id
     WHERE b.id=? AND b.user_id=?",
    [$bookingId, $uid]
);

if (!$booking || !in_array($booking['status'], ['Approved', 'In Progress', 'Ready for Collection', 'Completed'], true)) {
    http_response_code(404);
    exit('This booking is not available for payment.');
}
if (fetch_one('SELECT id FROM payments WHERE booking_id=?', [$bookingId])) {
    redirect('customer/booking-view.php?id=' . $bookingId);
}

$active = fetch_one(
    "SELECT sp.discount_percentage
     FROM user_subscriptions us
     JOIN subscription_plans sp ON sp.id=us.subscription_plan_id
     WHERE us.user_id=? AND us.status='Active' AND us.ends_at>NOW()
     ORDER BY sp.priority_level DESC LIMIT 1",
    [$uid]
);
$amount = (float)($booking['final_price'] ?? $booking['estimated_price']);
$discount = round($amount * ((float)($active['discount_percentage'] ?? 0)) / 100, 2);
$total = $amount - $discount;
$errors = [];
$method = post_string('method');
$last4Value = preg_replace('/\D/', '', post_string('card_last_four'));

if (request_method('POST')) {
    verify_csrf();
    if (!in_array($method, ['Cash', 'Card', 'Online Banking', 'E-Wallet'], true)) $errors[] = 'Choose a payment method.';
    if ($method === 'Card' && strlen($last4Value) !== 4) $errors[] = 'Enter exactly the last four card digits.';

    if (!$errors) {
        $reference = random_reference('PAY');
        $receipt = random_reference('RCP');
        query(
            "INSERT INTO payments
             (booking_id,user_id,payment_reference,receipt_number,method,amount,discount_amount,total_paid,status,card_last_four,transaction_note,paid_at)
             VALUES(?,?,?,?,?,?,?,?, 'Paid',?,?,NOW())",
            [$bookingId, $uid, $reference, $receipt, $method, $amount, $discount, $total, $method === 'Card' ? $last4Value : null, 'Academic demonstration payment. No live gateway was used.']
        );
        $paymentId = (int)db()->lastInsertId();
        flash('success', 'Demo payment recorded and receipt created.');
        redirect('receipt.php?id=' . $paymentId);
    }
}

$pageTitle = 'Demo Payment | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('customer/bookings.php')) ?>">Bookings</a></li><li class="breadcrumb-item"><a href="<?= e(url('customer/booking-view.php?id=' . $bookingId)) ?>"><?= e($booking['booking_reference']) ?></a></li><li class="breadcrumb-item active" aria-current="page">Demo payment</li></ol></nav>
    <div class="row g-4 justify-content-center">
        <div class="col-xl-8">
            <div class="page-heading mb-4"><div><h1 class="section-title mb-1">Record a demo payment</h1><p class="text-secondary mb-0">This academic payment record does not contact a bank or charge a real card.</p></div></div>

            <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Payment was not recorded.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

            <form method="post" class="form-card" data-submit-once novalidate>
                <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <strong>Demonstration only:</strong> Never enter a full card number, PIN, CVV or online-banking password.</div>

                <div class="d-flex align-items-start gap-3 mb-4"><span class="feature-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><div><h2 class="h4 fw-bold mb-1"><?= e($booking['service_name']) ?></h2><p class="text-secondary mb-0"><?= e($booking['workshop_name']) ?> · <?= e($booking['booking_reference']) ?></p></div></div>

                <div class="summary-panel mb-4" aria-label="Payment summary">
                    <div><span>Service amount</span><strong><?= money($amount) ?></strong></div>
                    <div><span>Subscription discount</span><strong>-<?= money($discount) ?></strong></div>
                    <div class="summary-total"><span>Total to record</span><strong><?= money($total) ?></strong></div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="payment_method">Payment method <?= required_mark() ?></label>
                    <select name="method" id="payment_method" class="form-select" required data-payment-method>
                        <option value="">Choose method</option>
                        <?php foreach (['Cash', 'Card', 'Online Banking', 'E-Wallet'] as $item): ?><option value="<?= e($item) ?>" <?= $method === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4 <?= $method === 'Card' ? '' : 'd-none' ?>" data-card-details>
                    <label class="form-label" for="card_last_four">Last four card digits <?= required_mark() ?></label>
                    <input id="card_last_four" name="card_last_four" maxlength="4" minlength="4" pattern="[0-9]{4}" inputmode="numeric" autocomplete="off" class="form-control" value="<?= e($last4Value) ?>" placeholder="e.g. 1234" <?= $method === 'Card' ? 'required' : '' ?>>
                    <div class="form-text">Only the final four digits are stored. Do not enter the complete card number.</div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-brand rounded-pill px-4" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Record demo payment</button>
                    <a class="btn btn-outline-secondary rounded-pill" href="<?= e(url('customer/booking-view.php?id=' . $bookingId)) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
