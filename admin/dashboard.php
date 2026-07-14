<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$stats = [
    'customers' => (int)(fetch_one("SELECT COUNT(*) c FROM users WHERE role='customer' AND status='Active'")['c'] ?? 0),
    'workshops' => (int)(fetch_one("SELECT COUNT(*) c FROM workshops WHERE status='Active'")['c'] ?? 0),
    'bookings' => (int)(fetch_one('SELECT COUNT(*) c FROM bookings')['c'] ?? 0),
    'pending_bookings' => (int)(fetch_one("SELECT COUNT(*) c FROM bookings WHERE status IN ('Pending','Reschedule Requested')")['c'] ?? 0),
    'requests' => (int)(fetch_one("SELECT COUNT(*) c FROM external_booking_requests r LEFT JOIN external_request_payments p ON p.external_request_id=r.id AND p.status='Paid' WHERE r.status IN ('Pending','Contacted') OR (r.status='Confirmed' AND p.id IS NULL)")['c'] ?? 0),
    'pending_reviews' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM reviews WHERE status='Pending') + (SELECT COUNT(*) FROM external_request_reviews WHERE status='Pending') c")['c'] ?? 0),
    'unpaid' => (int)(fetch_one("SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid' WHERE b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests r LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id AND ep.status='Paid' WHERE r.status='Confirmed' AND r.quoted_price>0 AND ep.id IS NULL) c")['c'] ?? 0),
    'sales' => (float)(fetch_one("SELECT (SELECT COALESCE(SUM(total_paid),0) FROM payments WHERE status='Paid') + (SELECT COALESCE(SUM(total_paid),0) FROM external_request_payments WHERE status='Paid') c")['c'] ?? 0),
    'monthly' => (float)(fetch_one("SELECT (SELECT COALESCE(SUM(total_paid),0) FROM payments WHERE status='Paid' AND YEAR(paid_at)=YEAR(CURDATE()) AND MONTH(paid_at)=MONTH(CURDATE())) + (SELECT COALESCE(SUM(total_paid),0) FROM external_request_payments WHERE status='Paid' AND YEAR(paid_at)=YEAR(CURDATE()) AND MONTH(paid_at)=MONTH(CURDATE())) c")['c'] ?? 0),
    'subscriptions' => (int)(fetch_one("SELECT COUNT(*) c FROM user_subscriptions WHERE status='Active' AND ends_at>NOW()")['c'] ?? 0),
];
$popular = fetch_one("SELECT s.name,COUNT(*) c FROM bookings b JOIN services s ON s.id=b.service_id GROUP BY s.id ORDER BY c DESC LIMIT 1");
$topWorkshop = fetch_one("SELECT w.name,COUNT(*) c FROM bookings b JOIN workshops w ON w.id=b.workshop_id GROUP BY w.id ORDER BY c DESC LIMIT 1");
$avgRating = (float)(fetch_one("SELECT COALESCE(AVG(rating),0) c FROM reviews WHERE status='Approved'")['c'] ?? 0);
$recent = fetch_all("SELECT b.*,u.name customer_name,w.name workshop_name,s.name service_name FROM bookings b JOIN users u ON u.id=b.user_id JOIN workshops w ON w.id=b.workshop_id JOIN services s ON s.id=b.service_id ORDER BY b.created_at DESC LIMIT 6");
$recentManagedPayments = fetch_all("SELECT p.*,u.name customer_name,'Managed booking' source_label FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 5");
$recentExternalPayments = fetch_all("SELECT p.*,u.name customer_name,'Live request' source_label FROM external_request_payments p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 5");
$recentPayments = array_merge($recentManagedPayments, $recentExternalPayments);
usort($recentPayments, static fn(array $a,array $b): int => (strtotime((string)($b['paid_at'] ?? $b['created_at'])) ?: 0) <=> (strtotime((string)($a['paid_at'] ?? $a['created_at'])) ?: 0));
$recentPayments = array_slice($recentPayments, 0, 5);

$pageTitle = 'Admin Dashboard';
$pageDescription = 'Monitor DH Motorsport workshops, requests, bookings, payments, customers, reviews and subscriptions.';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
  <header class="page-header"><div class="page-header-copy"><span class="section-kicker">Administration</span><h1 class="section-title mt-2 mb-1">Operations overview</h1><p class="text-secondary mb-0">Prioritise requests and bookings that need action, then monitor revenue and platform activity.</p></div><a href="<?= e(url('admin/workshop-create.php')) ?>" class="btn btn-brand rounded-pill"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add workshop</a></header>

  <section class="mb-4" aria-labelledby="attentionHeading">
    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0" id="attentionHeading">Needs attention</h2><span class="small text-secondary">Current actionable items</span></div>
    <div class="row g-3">
      <?php foreach ([
        ['Pending bookings',$stats['pending_bookings'],'bi-calendar2-exclamation','admin/bookings.php?status=Pending','Review booking decisions'],
        ['Workshop requests',$stats['requests'],'bi-send-exclamation','admin/workshop-requests.php','Contact, approve or follow payment'],
        ['Pending reviews',$stats['pending_reviews'],'bi-star-half','admin/reviews.php','Moderate customer reviews'],
        ['Payments required',$stats['unpaid'],'bi-credit-card-2-front','admin/payments.php','Approved appointments awaiting payment'],
      ] as [$label,$value,$icon,$path,$copy]): ?>
      <div class="col-xl-3 col-sm-6"><a class="stat-card attention-card d-block text-dark" href="<?= e(url($path)) ?>"><div class="d-flex justify-content-between align-items-start"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= e($value) ?></div><div class="small text-secondary mt-1"><?= e($copy) ?></div></div><span class="feature-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span></div></a></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="mb-4" aria-labelledby="platformStatsHeading">
    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0" id="platformStatsHeading">Platform summary</h2></div>
    <div class="row g-3">
      <?php foreach ([
        ['Active customers',$stats['customers'],'bi-people'],['Active workshops',$stats['workshops'],'bi-buildings'],['Managed bookings',$stats['bookings'],'bi-calendar-check'],['Active plans',$stats['subscriptions'],'bi-gem'],['Total sales',money($stats['sales']),'bi-wallet2'],['This month',money($stats['monthly']),'bi-graph-up-arrow'],
      ] as [$label,$value,$icon]): ?><div class="col-xl-2 col-md-4 col-sm-6"><div class="stat-card"><div class="d-flex justify-content-between align-items-start"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= e($value) ?></div></div><span class="feature-icon"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></span></div></div></div><?php endforeach; ?>
    </div>
  </section>

  <div class="row g-4 mb-4">
    <div class="col-lg-4"><article class="feature-card"><span class="feature-icon"><i class="bi bi-tools" aria-hidden="true"></i></span><div class="small text-secondary mt-3">Most booked service</div><h2 class="h4 fw-bold mb-1"><?= e($popular['name'] ?? 'No booking data') ?></h2><div class="small"><?= (int)($popular['c'] ?? 0) ?> bookings</div></article></div>
    <div class="col-lg-4"><article class="feature-card"><span class="feature-icon"><i class="bi bi-building-check" aria-hidden="true"></i></span><div class="small text-secondary mt-3">Most popular internal workshop</div><h2 class="h4 fw-bold mb-1"><?= e($topWorkshop['name'] ?? 'No booking data') ?></h2><div class="small"><?= (int)($topWorkshop['c'] ?? 0) ?> bookings</div></article></div>
    <div class="col-lg-4"><article class="feature-card"><span class="feature-icon"><i class="bi bi-star-fill" aria-hidden="true"></i></span><div class="small text-secondary mt-3">Approved internal review average</div><h2 class="h4 fw-bold mb-1"><?= number_format($avgRating, 1) ?>/5</h2><div class="small">Verified completed-booking reviews</div></article></div>
  </div>

  <div class="row g-4">
    <div class="col-xl-8">
      <section class="table-card" aria-labelledby="recentBookingsHeading"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-0" id="recentBookingsHeading">Recent bookings</h2><div class="small text-secondary">Latest internal workshop bookings.</div></div><a href="<?= e(url('admin/bookings.php')) ?>">View all</a></div>
      <?php if (!$recent): ?><div class="empty-state border-0 rounded-0"><i class="bi bi-calendar2" aria-hidden="true"></i><h3 class="h5 mt-2">No bookings yet</h3></div><?php else: ?><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Workshop</th><th scope="col">Appointment</th><th scope="col">Status</th></tr></thead><tbody><?php foreach ($recent as $booking): ?><tr><td><a class="fw-bold" href="<?= e(url('admin/booking-view.php?id=' . $booking['id'])) ?>"><?= e($booking['booking_reference']) ?></a><div class="small text-secondary"><?= e($booking['service_name']) ?></div></td><td><?= e($booking['customer_name']) ?></td><td><?= e($booking['workshop_name']) ?></td><td><?= e(human_date($booking['preferred_date'])) ?><div class="small text-secondary"><?= e(human_date($booking['preferred_time'], 'g:i A')) ?></div></td><td><span class="badge text-bg-<?= badge_class($booking['status']) ?>"><i class="bi <?= e(status_icon($booking['status'])) ?>" aria-hidden="true"></i><?= e($booking['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    </div>
    <div class="col-xl-4">
      <section class="form-card h-100" aria-labelledby="recentPaymentsHeading"><div class="d-flex justify-content-between align-items-center"><h2 class="h5 fw-bold mb-0" id="recentPaymentsHeading">Recent payments</h2><a class="small" href="<?= e(url('admin/payments.php')) ?>">View all</a></div>
        <?php if (!$recentPayments): ?><div class="empty-state border-0 p-3 mt-3" style="min-height:180px"><i class="bi bi-receipt" aria-hidden="true"></i><p class="text-secondary mb-0">No payment records.</p></div><?php else: ?><div class="d-grid gap-3 mt-3"><?php foreach ($recentPayments as $payment): ?><div class="d-flex justify-content-between gap-3 border-bottom pb-3"><div><strong class="d-block"><?= e($payment['customer_name']) ?></strong><span class="small text-secondary"><?= e($payment['payment_reference']) ?> · <?= e($payment['method']) ?> · <?= e($payment['source_label']) ?></span></div><div class="text-end"><strong><?= e(money($payment['total_paid'])) ?></strong><div><span class="badge text-bg-<?= badge_class($payment['status']) ?>"><?= e($payment['status']) ?></span></div></div></div><?php endforeach; ?></div><?php endif; ?>
      </section>
    </div>
  </div>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
