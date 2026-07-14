<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$from = get_string('date_from', date('Y-m-01'));
$to = get_string('date_to', date('Y-m-d'));
$filterError = null;
if (validate_date_value($from) || validate_date_value($to) || $from > $to) {
    $filterError = 'Choose a valid date range where the start date is not after the end date.';
    $from = date('Y-m-01');
    $to = date('Y-m-d');
}

$fromDateTime = $from . ' 00:00:00';
$toExclusive = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';

$managedSummary = fetch_one(
    "SELECT COUNT(*) orders,
            COALESCE(SUM(CASE WHEN status NOT IN ('Completed','Rejected','Cancelled') THEN 1 ELSE 0 END),0) active,
            COALESCE(SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END),0) completed,
            COALESCE(SUM(CASE WHEN status IN ('Rejected','Cancelled') THEN 1 ELSE 0 END),0) closed
     FROM bookings
     WHERE created_at>=? AND created_at<?",
    [$fromDateTime, $toExclusive]
) ?? ['orders'=>0,'active'=>0,'completed'=>0,'closed'=>0];

$liveSummary = fetch_one(
    "SELECT COUNT(*) orders,
            COALESCE(SUM(CASE WHEN status IN ('Pending','Contacted','Confirmed') THEN 1 ELSE 0 END),0) active,
            COALESCE(SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END),0) completed,
            COALESCE(SUM(CASE WHEN status IN ('Rejected','Cancelled') THEN 1 ELSE 0 END),0) closed
     FROM external_booking_requests
     WHERE created_at>=? AND created_at<?",
    [$fromDateTime, $toExclusive]
) ?? ['orders'=>0,'active'=>0,'completed'=>0,'closed'=>0];

$managedSales = fetch_one(
    "SELECT COUNT(*) transactions,COALESCE(SUM(total_paid),0) revenue
     FROM payments
     WHERE status='Paid' AND paid_at>=? AND paid_at<?",
    [$fromDateTime, $toExclusive]
) ?? ['transactions'=>0,'revenue'=>0];

$liveSales = fetch_one(
    "SELECT COUNT(*) transactions,COALESCE(SUM(total_paid),0) revenue
     FROM external_request_payments
     WHERE status='Paid' AND paid_at>=? AND paid_at<?",
    [$fromDateTime, $toExclusive]
) ?? ['transactions'=>0,'revenue'=>0];

$reviewSummary = fetch_one(
    "SELECT COUNT(*) approved_reviews,COALESCE(AVG(rating),0) avg_rating
     FROM reviews
     WHERE status='Approved' AND created_at>=? AND created_at<?",
    [$fromDateTime, $toExclusive]
) ?? ['approved_reviews'=>0,'avg_rating'=>0];

$totalOrders = (int)$managedSummary['orders'] + (int)$liveSummary['orders'];
$totalActive = (int)$managedSummary['active'] + (int)$liveSummary['active'];
$totalCompleted = (int)$managedSummary['completed'] + (int)$liveSummary['completed'];
$totalTransactions = (int)$managedSales['transactions'] + (int)$liveSales['transactions'];
$totalRevenue = (float)$managedSales['revenue'] + (float)$liveSales['revenue'];

$managedStatusRows = fetch_all(
    "SELECT status,COUNT(*) total FROM bookings WHERE created_at>=? AND created_at<? GROUP BY status ORDER BY total DESC,status",
    [$fromDateTime, $toExclusive]
);
$liveStatusRows = fetch_all(
    "SELECT status,COUNT(*) total FROM external_booking_requests WHERE created_at>=? AND created_at<? GROUP BY status ORDER BY total DESC,status",
    [$fromDateTime, $toExclusive]
);

$managedWorkshopRows = fetch_all(
    "SELECT w.id,w.name,
            COUNT(DISTINCT CASE WHEN b.created_at>=? AND b.created_at<? THEN b.id END) orders,
            COUNT(DISTINCT CASE WHEN b.created_at>=? AND b.created_at<? AND b.status='Completed' THEN b.id END) completed,
            COALESCE(SUM(CASE WHEN p.status='Paid' AND p.paid_at>=? AND p.paid_at<? THEN p.total_paid ELSE 0 END),0) revenue,
            COALESCE(AVG(CASE WHEN rv.status='Approved' AND rv.created_at>=? AND rv.created_at<? THEN rv.rating END),0) avg_rating
     FROM workshops w
     LEFT JOIN bookings b ON b.workshop_id=w.id
     LEFT JOIN payments p ON p.booking_id=b.id
     LEFT JOIN reviews rv ON rv.booking_id=b.id
     GROUP BY w.id,w.name
     HAVING orders>0 OR revenue>0
     ORDER BY revenue DESC,orders DESC,w.name",
    [$fromDateTime,$toExclusive,$fromDateTime,$toExclusive,$fromDateTime,$toExclusive,$fromDateTime,$toExclusive]
);

$liveWorkshopRows = fetch_all(
    "SELECT r.google_place_id,
            COUNT(DISTINCT CASE WHEN r.created_at>=? AND r.created_at<? THEN r.id END) orders,
            COUNT(DISTINCT CASE WHEN r.created_at>=? AND r.created_at<? AND r.status='Completed' THEN r.id END) completed,
            COUNT(DISTINCT CASE WHEN ep.status='Paid' AND ep.paid_at>=? AND ep.paid_at<? THEN ep.id END) paid_transactions,
            COALESCE(SUM(CASE WHEN ep.status='Paid' AND ep.paid_at>=? AND ep.paid_at<? THEN ep.total_paid ELSE 0 END),0) revenue
     FROM external_booking_requests r
     LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id
     GROUP BY r.google_place_id
     HAVING orders>0 OR paid_transactions>0
     ORDER BY revenue DESC,orders DESC",
    [$fromDateTime,$toExclusive,$fromDateTime,$toExclusive,$fromDateTime,$toExclusive,$fromDateTime,$toExclusive]
);

$workshopPerformance = [];
foreach ($managedWorkshopRows as $row) {
    $workshopPerformance[] = [
        'type' => 'Managed',
        'name' => $row['name'],
        'orders' => (int)$row['orders'],
        'completed' => (int)$row['completed'],
        'paid_transactions' => null,
        'revenue' => (float)$row['revenue'],
        'rating' => (float)$row['avg_rating'],
        'maps_url' => null,
    ];
}
foreach ($liveWorkshopRows as $row) {
    $place = google_place_details($row['google_place_id']);
    $workshopPerformance[] = [
        'type' => 'Live request',
        'name' => $place['name'] ?? 'Live Google workshop',
        'orders' => (int)$row['orders'],
        'completed' => (int)$row['completed'],
        'paid_transactions' => (int)$row['paid_transactions'],
        'revenue' => (float)$row['revenue'],
        'rating' => null,
        'maps_url' => $place ? safe_external_url($place['maps_url'] ?? null, google_maps_fallback_url($row['google_place_id'])) : google_maps_fallback_url($row['google_place_id']),
    ];
}
usort($workshopPerformance, static fn(array $a, array $b): int => ($b['revenue'] <=> $a['revenue']) ?: ($b['orders'] <=> $a['orders']) ?: strcasecmp($a['name'], $b['name']));

$servicePerformance = [];
$ensureService = static function (array &$stats, array $row): void {
    $id = (int)$row['id'];
    if (!isset($stats[$id])) {
        $stats[$id] = [
            'name' => $row['name'],
            'managed_orders' => 0,
            'live_orders' => 0,
            'completed' => 0,
            'paid_transactions' => 0,
            'revenue' => 0.0,
        ];
    }
};

foreach (fetch_all(
    "SELECT s.id,s.name,COUNT(*) orders,COALESCE(SUM(CASE WHEN b.status='Completed' THEN 1 ELSE 0 END),0) completed
     FROM bookings b JOIN services s ON s.id=b.service_id
     WHERE b.created_at>=? AND b.created_at<? GROUP BY s.id,s.name",
    [$fromDateTime,$toExclusive]
) as $row) {
    $ensureService($servicePerformance, $row);
    $servicePerformance[(int)$row['id']]['managed_orders'] = (int)$row['orders'];
    $servicePerformance[(int)$row['id']]['completed'] += (int)$row['completed'];
}
foreach (fetch_all(
    "SELECT s.id,s.name,COUNT(*) orders,COALESCE(SUM(CASE WHEN r.status='Completed' THEN 1 ELSE 0 END),0) completed
     FROM external_booking_requests r JOIN services s ON s.id=r.service_id
     WHERE r.created_at>=? AND r.created_at<? GROUP BY s.id,s.name",
    [$fromDateTime,$toExclusive]
) as $row) {
    $ensureService($servicePerformance, $row);
    $servicePerformance[(int)$row['id']]['live_orders'] = (int)$row['orders'];
    $servicePerformance[(int)$row['id']]['completed'] += (int)$row['completed'];
}
foreach (fetch_all(
    "SELECT s.id,s.name,COUNT(*) transactions,COALESCE(SUM(p.total_paid),0) revenue
     FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN services s ON s.id=b.service_id
     WHERE p.status='Paid' AND p.paid_at>=? AND p.paid_at<? GROUP BY s.id,s.name",
    [$fromDateTime,$toExclusive]
) as $row) {
    $ensureService($servicePerformance, $row);
    $servicePerformance[(int)$row['id']]['paid_transactions'] += (int)$row['transactions'];
    $servicePerformance[(int)$row['id']]['revenue'] += (float)$row['revenue'];
}
foreach (fetch_all(
    "SELECT s.id,s.name,COUNT(*) transactions,COALESCE(SUM(ep.total_paid),0) revenue
     FROM external_request_payments ep JOIN external_booking_requests r ON r.id=ep.external_request_id JOIN services s ON s.id=r.service_id
     WHERE ep.status='Paid' AND ep.paid_at>=? AND ep.paid_at<? GROUP BY s.id,s.name",
    [$fromDateTime,$toExclusive]
) as $row) {
    $ensureService($servicePerformance, $row);
    $servicePerformance[(int)$row['id']]['paid_transactions'] += (int)$row['transactions'];
    $servicePerformance[(int)$row['id']]['revenue'] += (float)$row['revenue'];
}
$servicePerformance = array_values($servicePerformance);
usort($servicePerformance, static function (array $a, array $b): int {
    $aOrders = $a['managed_orders'] + $a['live_orders'];
    $bOrders = $b['managed_orders'] + $b['live_orders'];
    return ($bOrders <=> $aOrders) ?: ($b['revenue'] <=> $a['revenue']) ?: strcasecmp($a['name'], $b['name']);
});

$orderRegister = fetch_all(
    "SELECT * FROM (
        SELECT 'managed' source,b.id source_id,b.booking_reference reference,u.name customer_name,w.name workshop_name,NULL google_place_id,s.name service_name,b.preferred_date,b.preferred_time,b.status,p.status payment_status,p.total_paid,b.created_at
        FROM bookings b
        JOIN users u ON u.id=b.user_id
        JOIN workshops w ON w.id=b.workshop_id
        JOIN services s ON s.id=b.service_id
        LEFT JOIN payments p ON p.booking_id=b.id
        WHERE b.created_at>=? AND b.created_at<?

        UNION ALL

        SELECT 'live' source,r.id source_id,r.request_reference reference,u.name customer_name,'Live Google workshop' workshop_name,r.google_place_id,s.name service_name,r.preferred_date,r.preferred_time,r.status,ep.status payment_status,ep.total_paid,r.created_at
        FROM external_booking_requests r
        JOIN users u ON u.id=r.user_id
        JOIN services s ON s.id=r.service_id
        LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id
        WHERE r.created_at>=? AND r.created_at<?
    ) orders
    ORDER BY created_at DESC",
    [$fromDateTime,$toExclusive,$fromDateTime,$toExclusive]
);
foreach ($orderRegister as &$order) {
    if ($order['source']==='live') {
        $place = google_place_details($order['google_place_id']);
        if (!empty($place['name'])) $order['workshop_name'] = $place['name'];
    }
}
unset($order);

$paidTransactions = fetch_all(
    "SELECT * FROM (
        SELECT 'managed' source,p.id payment_id,p.payment_reference,p.receipt_number,p.method,p.total_paid,p.paid_at,b.booking_reference order_reference,u.name customer_name,w.name workshop_name,NULL google_place_id,s.name service_name
        FROM payments p
        JOIN bookings b ON b.id=p.booking_id
        JOIN users u ON u.id=p.user_id
        JOIN workshops w ON w.id=b.workshop_id
        JOIN services s ON s.id=b.service_id
        WHERE p.status='Paid' AND p.paid_at>=? AND p.paid_at<?

        UNION ALL

        SELECT 'live' source,ep.id payment_id,ep.payment_reference,ep.receipt_number,ep.method,ep.total_paid,ep.paid_at,r.request_reference order_reference,u.name customer_name,'Live Google workshop' workshop_name,r.google_place_id,s.name service_name
        FROM external_request_payments ep
        JOIN external_booking_requests r ON r.id=ep.external_request_id
        JOIN users u ON u.id=ep.user_id
        JOIN services s ON s.id=r.service_id
        WHERE ep.status='Paid' AND ep.paid_at>=? AND ep.paid_at<?
    ) sales
    ORDER BY paid_at DESC",
    [$fromDateTime,$toExclusive,$fromDateTime,$toExclusive]
);
foreach ($paidTransactions as &$transaction) {
    if ($transaction['source']==='live') {
        $place = google_place_details($transaction['google_place_id']);
        if (!empty($place['name'])) $transaction['workshop_name'] = $place['name'];
        $transaction['receipt_url'] = url('external-receipt.php?id='.(int)$transaction['payment_id']);
    } else {
        $transaction['receipt_url'] = url('receipt.php?id='.(int)$transaction['payment_id']);
    }
}
unset($transaction);

$pageTitle = 'Management Reports | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><span class="section-kicker">Real order intelligence</span><h1 class="section-title mb-1 mt-2">Management reports</h1><p class="text-secondary mb-0">Review actual managed bookings, live workshop requests, paid sales and combined service performance.</p></div><button type="button" onclick="window.print()" class="btn btn-brand rounded-pill no-print"><i class="bi bi-printer" aria-hidden="true"></i> Print / Save PDF</button></div>

    <?php if ($filterError): ?><div class="alert alert-warning" role="alert"><?= e($filterError) ?> The current month is shown instead.</div><?php endif; ?>
    <form class="form-card mb-4 no-print" method="get">
        <div class="row g-3 align-items-end"><div class="col-sm-6 col-md-3"><label class="form-label" for="date_from">From date</label><input id="date_from" type="date" name="date_from" class="form-control" value="<?= e($from) ?>" required></div><div class="col-sm-6 col-md-3"><label class="form-label" for="date_to">To date</label><input id="date_to" type="date" name="date_to" class="form-control" value="<?= e($to) ?>" required></div><div class="col-auto"><button class="btn btn-outline-brand" type="submit"><i class="bi bi-bar-chart" aria-hidden="true"></i> Generate report</button></div></div>
    </form>

    <div class="alert alert-info"><strong>How this report is calculated:</strong> Order counts use the date the customer actually submitted the order. Paid sales use the real payment date. This means a request submitted today is counted today even when its preferred appointment is on a future date.</div>

    <div class="print-only"><h1>DH Motorsport Management Report</h1><p><?= e(human_date($from) . ' to ' . human_date($to)) ?></p></div>
    <p class="small text-secondary mb-3">Reporting period: <strong><?= e(human_date($from) . ' – ' . human_date($to)) ?></strong></p>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Real orders', $totalOrders, 'bi-collection'],
            ['Active / unfinished', $totalActive, 'bi-hourglass-split'],
            ['Completed services', $totalCompleted, 'bi-check-circle'],
            ['Paid sales', money($totalRevenue), 'bi-cash-stack'],
        ] as [$label,$value,$icon]): ?>
        <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="d-flex justify-content-between align-items-start gap-3"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= e($value) ?></div></div><i class="bi <?= e($icon) ?> fs-4 text-brand" aria-hidden="true"></i></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6"><div class="form-card h-100"><div class="d-flex justify-content-between gap-3 align-items-start"><div><span class="section-kicker">Managed bookings</span><h2 class="h5 fw-bold mt-2 mb-1">DH-managed order workflow</h2><p class="small text-secondary mb-0">Orders created directly with workshops stored in this system.</p></div><a class="btn btn-sm btn-outline-brand rounded-pill no-print" href="<?= e(url('admin/bookings.php?source=managed')) ?>">Open orders</a></div><div class="row g-3 mt-2"><div class="col-6 col-md-3"><div class="small text-secondary">Orders</div><strong class="fs-4"><?= (int)$managedSummary['orders'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Active</div><strong class="fs-4"><?= (int)$managedSummary['active'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Completed</div><strong class="fs-4"><?= (int)$managedSummary['completed'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Paid sales</div><strong class="fs-5"><?= money($managedSales['revenue']) ?></strong></div></div><div class="d-flex gap-2 flex-wrap mt-3"><?php foreach($managedStatusRows as $row): ?><span class="badge text-bg-<?= e(badge_class($row['status'])) ?>"><?= e($row['status']) ?>: <?= (int)$row['total'] ?></span><?php endforeach; ?><?php if(!$managedStatusRows): ?><span class="small text-secondary">No managed orders submitted in this period.</span><?php endif; ?></div></div></div>
        <div class="col-xl-6"><div class="form-card h-100"><div class="d-flex justify-content-between gap-3 align-items-start"><div><span class="section-kicker">Live workshop requests</span><h2 class="h5 fw-bold mt-2 mb-1">Google workshop order workflow</h2><p class="small text-secondary mb-0">Real requests submitted from live workshop search results.</p></div><a class="btn btn-sm btn-outline-brand rounded-pill no-print" href="<?= e(url('admin/bookings.php?source=live')) ?>">Open orders</a></div><div class="row g-3 mt-2"><div class="col-6 col-md-3"><div class="small text-secondary">Requests</div><strong class="fs-4"><?= (int)$liveSummary['orders'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Active</div><strong class="fs-4"><?= (int)$liveSummary['active'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Completed</div><strong class="fs-4"><?= (int)$liveSummary['completed'] ?></strong></div><div class="col-6 col-md-3"><div class="small text-secondary">Paid sales</div><strong class="fs-5"><?= money($liveSales['revenue']) ?></strong></div></div><div class="d-flex gap-2 flex-wrap mt-3"><?php foreach($liveStatusRows as $row): ?><span class="badge text-bg-<?= e(badge_class($row['status'])) ?>"><?= e(external_request_status_label($row['status'])) ?>: <?= (int)$row['total'] ?></span><?php endforeach; ?><?php if(!$liveStatusRows): ?><span class="small text-secondary">No live requests submitted in this period.</span><?php endif; ?></div></div></div>
    </div>

    <div class="table-card mb-4"><div class="table-card-header"><div><span class="section-kicker">Real order register</span><h2 class="h5 fw-bold mt-2 mb-1">Every order submitted in this period</h2><p class="small text-secondary mb-0">Use the Bookings page for detailed filtering and order management.</p></div><a class="btn btn-sm btn-outline-brand rounded-pill no-print" href="<?= e(url('admin/bookings.php')) ?>">Open all orders</a></div><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Every managed booking and live workshop request submitted during the selected period</caption><thead><tr><th>Order</th><th>Type</th><th>Customer</th><th>Workshop &amp; service</th><th>Submitted</th><th>Appointment</th><th>Status</th><th>Payment</th></tr></thead><tbody>
        <?php if(!$orderRegister): ?><tr><td colspan="8" class="text-center py-5 text-secondary">No orders were submitted in this reporting period.</td></tr><?php endif; ?>
        <?php foreach($orderRegister as $order): $isLive=$order['source']==='live'; $displayStatus=$isLive?external_request_status_label($order['status'],$order['payment_status']):$order['status']; ?><tr><td><strong><?= e($order['reference']) ?></strong></td><td><span class="source-label"><i class="bi <?= $isLive?'bi-google':'bi-building-check' ?>" aria-hidden="true"></i><?= $isLive?'Live request':'Managed' ?></span></td><td><?= e($order['customer_name']) ?></td><td><strong><?= e($order['workshop_name']) ?></strong><div class="small text-secondary"><?= e($order['service_name']) ?></div></td><td class="text-nowrap"><?= e(human_date($order['created_at'],'j M Y')) ?><div class="small text-secondary"><?= e(human_date($order['created_at'],'g:i A')) ?></div></td><td class="text-nowrap"><?= e(human_date($order['preferred_date'])) ?><div class="small text-secondary"><?= e(date('g:i A',strtotime($order['preferred_time']))) ?></div></td><td><span class="badge text-bg-<?= e(badge_class($order['status'])) ?>"><?= e($displayStatus) ?></span></td><td><?php if($order['payment_status']==='Paid'): ?><span class="badge text-bg-success">Paid</span><div class="small text-secondary mt-1"><?= money($order['total_paid']) ?></div><?php elseif($isLive && $order['status']==='Confirmed'): ?><span class="badge text-bg-warning">Payment required</span><?php else: ?><span class="small text-secondary">Not paid</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>

    <div class="table-card mb-4"><div class="table-card-header"><div><span class="section-kicker">Paid sales</span><h2 class="h5 fw-bold mt-2 mb-1">Actual paid transactions</h2><p class="small text-secondary mb-0"><?= (int)$totalTransactions ?> paid transaction<?= $totalTransactions===1?'':'s' ?> recorded by payment date.</p></div><strong class="fs-4"><?= money($totalRevenue) ?></strong></div><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Paid sales transactions during the selected period</caption><thead><tr><th>Payment</th><th>Order type</th><th>Customer</th><th>Workshop &amp; service</th><th>Method</th><th>Paid date</th><th>Total</th></tr></thead><tbody>
        <?php if(!$paidTransactions): ?><tr><td colspan="7" class="text-center py-5 text-secondary">No paid transactions were recorded in this period.</td></tr><?php endif; ?>
        <?php foreach($paidTransactions as $transaction): ?><tr><td><a class="fw-bold" href="<?= e($transaction['receipt_url']) ?>"><?= e($transaction['payment_reference']) ?></a><div class="small text-secondary"><?= e($transaction['order_reference']) ?></div></td><td><span class="source-label"><i class="bi <?= $transaction['source']==='live'?'bi-google':'bi-building-check' ?>" aria-hidden="true"></i><?= $transaction['source']==='live'?'Live request':'Managed' ?></span></td><td><?= e($transaction['customer_name']) ?></td><td><strong><?= e($transaction['workshop_name']) ?></strong><div class="small text-secondary"><?= e($transaction['service_name']) ?></div></td><td><?= e($transaction['method']) ?></td><td class="text-nowrap"><?= e(human_date($transaction['paid_at'],'j M Y, g:i A')) ?></td><td class="fw-bold"><?= money($transaction['total_paid']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>

    <div class="row g-4">
        <div class="col-xl-7"><div class="table-card h-100"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-1">Workshop performance</h2><p class="small text-secondary mb-0">Managed and live workshops with real order or paid-sales activity.</p></div></div><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Workshop performance based on real orders and payments</caption><thead><tr><th>Workshop</th><th>Type</th><th>Orders</th><th>Completed</th><th>Paid revenue</th><th>Review</th></tr></thead><tbody>
            <?php if(!$workshopPerformance): ?><tr><td colspan="6" class="text-center py-5 text-secondary">No workshop activity was recorded in this period.</td></tr><?php endif; ?>
            <?php foreach($workshopPerformance as $workshop): ?><tr><th scope="row"><?php if($workshop['maps_url']): ?><a target="_blank" rel="noopener" href="<?= e($workshop['maps_url']) ?>"><?= e($workshop['name']) ?></a><?php else: ?><?= e($workshop['name']) ?><?php endif; ?></th><td><span class="source-label"><?= e($workshop['type']) ?></span></td><td><?= (int)$workshop['orders'] ?></td><td><?= (int)$workshop['completed'] ?></td><td><?= money($workshop['revenue']) ?></td><td><?= $workshop['rating']!==null && $workshop['rating']>0 ? number_format($workshop['rating'],1).'/5' : ($workshop['type']==='Live request'?'Google listing review not stored': 'No approved reviews') ?></td></tr><?php endforeach; ?>
            </tbody></table></div></div></div>
        <div class="col-xl-5"><div class="table-card h-100"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-1">Service performance</h2><p class="small text-secondary mb-0">Combined demand and paid revenue from both order channels.</p></div></div><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Combined service performance</caption><thead><tr><th>Service</th><th>Managed</th><th>Live</th><th>Completed</th><th>Paid sales</th></tr></thead><tbody>
            <?php if(!$servicePerformance): ?><tr><td colspan="5" class="text-center py-5 text-secondary">No service activity was recorded in this period.</td></tr><?php endif; ?>
            <?php foreach($servicePerformance as $service): ?><tr><th scope="row"><?= e($service['name']) ?></th><td><?= (int)$service['managed_orders'] ?></td><td><?= (int)$service['live_orders'] ?></td><td><?= (int)$service['completed'] ?></td><td><strong><?= money($service['revenue']) ?></strong><div class="small text-secondary"><?= (int)$service['paid_transactions'] ?> payment<?= (int)$service['paid_transactions']===1?'':'s' ?></div></td></tr><?php endforeach; ?>
            </tbody></table></div></div></div>
    </div>

    <?php if((int)$reviewSummary['approved_reviews']>0): ?><div class="alert alert-light border mt-4"><strong>Approved managed-workshop reviews:</strong> <?= (int)$reviewSummary['approved_reviews'] ?> review<?= (int)$reviewSummary['approved_reviews']===1?'':'s' ?> with an average of <?= number_format((float)$reviewSummary['avg_rating'],1) ?>/5 during this period.</div><?php endif; ?>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
