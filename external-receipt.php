<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$payment = fetch_one(
    "SELECT p.*,r.request_reference,r.preferred_date,r.preferred_time,r.google_place_id,r.status request_status,
            u.name customer_name,u.email customer_email,s.name service_name,v.plate_number,
            v.custom_make,v.custom_model,mk.name make_name,md.name model_name
     FROM external_request_payments p
     JOIN external_booking_requests r ON r.id=p.external_request_id
     JOIN users u ON u.id=p.user_id
     JOIN services s ON s.id=r.service_id
     JOIN vehicles v ON v.id=r.vehicle_id
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     WHERE p.id=?",
    [$id]
);
if (!$payment || (!is_admin() && (int)$payment['user_id'] !== (int)user()['id'])) {
    http_response_code(404);
    exit('Receipt not found.');
}
$place = google_place_details($payment['google_place_id']);
$workshopName = $place['name'] ?? 'Selected live workshop';
$workshopAddress = $place['address'] ?? 'Open the Google Maps listing for current workshop details.';
$pageTitle = 'Receipt ' . $payment['receipt_number'];
require APP_ROOT . '/includes/header.php';
?>
<section class="py-5"><div class="container" style="max-width:850px"><div class="form-card"><div class="d-flex justify-content-between align-items-start border-bottom pb-4"><div><div class="d-flex align-items-center gap-2"><span class="brand-mark"><i class="bi bi-speedometer2"></i></span><div><h1 class="h3 fw-bold mb-0">DH Motorsport</h1><div class="text-secondary">Workshop request payment receipt</div></div></div></div><div class="text-end"><div class="small text-secondary">Receipt number</div><div class="h5 fw-bold"><?= e($payment['receipt_number']) ?></div><span class="badge text-bg-<?= badge_class($payment['status']) ?>"><?= e($payment['status']) ?></span></div></div>
<div class="row g-4 py-4"><div class="col-md-6"><h2 class="h6 text-uppercase text-secondary">Customer</h2><strong><?= e($payment['customer_name']) ?></strong><br><?= e($payment['customer_email']) ?><br><?= e($payment['plate_number'].' · '.trim(vehicle_make_name($payment).' '.vehicle_model_name($payment))) ?></div><div class="col-md-6"><h2 class="h6 text-uppercase text-secondary">Independent workshop</h2><strong><?= e($workshopName) ?></strong><br><?= e($workshopAddress) ?><?php if($place): ?><br><a target="_blank" rel="noopener" href="<?= e(safe_external_url($place['maps_url'],google_maps_fallback_url($payment['google_place_id']))) ?>">Open Google Maps listing</a><?php endif; ?></div></div>
<div class="table-responsive"><table class="table"><tbody><tr><th>Request reference</th><td class="text-end"><?= e($payment['request_reference']) ?></td></tr><tr><th>Service</th><td class="text-end"><?= e($payment['service_name']) ?></td></tr><tr><th>Appointment</th><td class="text-end"><?= e(human_date($payment['preferred_date']).' · '.human_date($payment['preferred_time'],'g:i A')) ?></td></tr><tr><th>Payment reference</th><td class="text-end"><?= e($payment['payment_reference']) ?></td></tr><tr><th>Payment method</th><td class="text-end"><?= e($payment['method']) ?><?= $payment['card_last_four']?' ending '.$payment['card_last_four']:'' ?></td></tr><tr><th>Approved amount</th><td class="text-end"><?= money($payment['amount']) ?></td></tr><tr><th>Subscription discount</th><td class="text-end">-<?= money($payment['discount_amount']) ?></td></tr><tr class="fs-5"><th>Total paid</th><td class="text-end fw-bold"><?= money($payment['total_paid']) ?></td></tr><tr><th>Payment date</th><td class="text-end"><?= $payment['paid_at']?e(human_date($payment['paid_at'],'j M Y, g:i A')):'Not paid' ?></td></tr></tbody></table></div>
<p class="small text-secondary mt-4 mb-0">This is an academic demonstration payment record for an appointment requested from an independent workshop. It is not a live bank settlement or a workshop-issued tax invoice.</p><?php if($place): ?><div class="google-results-attribution mt-3"><?= google_attribution_html($place['attributions']) ?></div><?php endif; ?><div class="d-flex gap-2 mt-4 no-print"><button onclick="window.print()" class="btn btn-brand rounded-pill"><i class="bi bi-printer"></i> Print or save as PDF</button><a href="<?= e(is_admin()?url('admin/payments.php'):url('customer/payments.php')) ?>" class="btn btn-outline-dark rounded-pill">Back to payments</a></div></div></div></section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
