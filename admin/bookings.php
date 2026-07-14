<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$search = get_string('search');
$source = get_string('source');
$status = get_string('status');
$condition = get_string('condition');
$payment = get_string('payment');

$allowedSources = ['managed', 'live'];
$allowedConditions = ['active', 'completed', 'closed'];
$allowedPayments = ['paid', 'unpaid'];
$allStatuses = array_values(array_unique(array_merge(BOOKING_STATUSES, EXTERNAL_BOOKING_STATUSES)));
$statusOrder = [
    'Pending', 'Contacted', 'Confirmed', 'Approved', 'Reschedule Requested',
    'In Progress', 'Ready for Collection', 'Completed', 'Rejected', 'Cancelled',
];
usort($allStatuses, static function (string $left, string $right) use ($statusOrder): int {
    $leftIndex = array_search($left, $statusOrder, true);
    $rightIndex = array_search($right, $statusOrder, true);
    return ($leftIndex === false ? 999 : $leftIndex) <=> ($rightIndex === false ? 999 : $rightIndex);
});

if (!in_array($source, $allowedSources, true)) $source = '';
if (!in_array($status, $allStatuses, true)) $status = '';
if (!in_array($condition, $allowedConditions, true)) $condition = '';
if (!in_array($payment, $allowedPayments, true)) $payment = '';

$ordersSql = "
    SELECT
        'managed' source,
        b.id source_id,
        b.booking_reference reference,
        u.name customer_name,
        u.phone customer_phone,
        v.plate_number,
        w.name workshop_name,
        NULL google_place_id,
        s.name service_name,
        b.preferred_date,
        b.preferred_time,
        b.status,
        p.status payment_status,
        p.total_paid,
        p.id payment_id,
        b.created_at
    FROM bookings b
    JOIN users u ON u.id=b.user_id
    JOIN vehicles v ON v.id=b.vehicle_id
    JOIN workshops w ON w.id=b.workshop_id
    JOIN services s ON s.id=b.service_id
    LEFT JOIN payments p ON p.booking_id=b.id

    UNION ALL

    SELECT
        'live' source,
        r.id source_id,
        r.request_reference reference,
        u.name customer_name,
        u.phone customer_phone,
        v.plate_number,
        'Live Google workshop' workshop_name,
        r.google_place_id,
        s.name service_name,
        r.preferred_date,
        r.preferred_time,
        r.status,
        ep.status payment_status,
        ep.total_paid,
        ep.id payment_id,
        r.created_at
    FROM external_booking_requests r
    JOIN users u ON u.id=r.user_id
    JOIN vehicles v ON v.id=r.vehicle_id
    JOIN services s ON s.id=r.service_id
    LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id
";

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $term = '%' . $search . '%';
    $where[] = '(o.reference LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.plate_number LIKE ? OR o.workshop_name LIKE ? OR o.service_name LIKE ?)';
    array_push($params, $term, $term, $term, $term, $term, $term);
}
if ($source !== '') {
    $where[] = 'o.source=?';
    $params[] = $source;
}
if ($status !== '') {
    $where[] = 'o.status=?';
    $params[] = $status;
}
if ($condition === 'active') {
    $where[] = "o.status NOT IN ('Completed','Rejected','Cancelled')";
} elseif ($condition === 'completed') {
    $where[] = "o.status='Completed'";
} elseif ($condition === 'closed') {
    $where[] = "o.status IN ('Rejected','Cancelled')";
}
if ($payment === 'paid') {
    $where[] = "o.payment_status='Paid'";
} elseif ($payment === 'unpaid') {
    $where[] = "(o.payment_status IS NULL OR o.payment_status<>'Paid')";
}
$whereSql = implode(' AND ', $where);

$totals = fetch_one(
    "SELECT COUNT(*) total,
            COALESCE(SUM(CASE WHEN o.status NOT IN ('Completed','Rejected','Cancelled') THEN 1 ELSE 0 END),0) active,
            COALESCE(SUM(CASE WHEN o.status='Completed' THEN 1 ELSE 0 END),0) completed,
            COALESCE(SUM(CASE WHEN o.payment_status='Paid' THEN 1 ELSE 0 END),0) paid
     FROM ({$ordersSql}) o"
) ?? ['total' => 0, 'active' => 0, 'completed' => 0, 'paid' => 0];

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;
$total = (int)(fetch_one(
    "SELECT COUNT(*) c FROM ({$ordersSql}) o WHERE {$whereSql}",
    $params
)['c'] ?? 0);

$orders = fetch_all(
    "SELECT o.*
     FROM ({$ordersSql}) o
     WHERE {$whereSql}
     ORDER BY
        CASE
            WHEN o.status IN ('Pending','Contacted','Confirmed','Approved','Reschedule Requested','In Progress','Ready for Collection') THEN 0
            WHEN o.status='Completed' THEN 1
            ELSE 2
        END,
        o.created_at DESC,
        o.preferred_date DESC,
        o.preferred_time DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

foreach ($orders as &$order) {
    if ($order['source'] === 'live' && !empty($order['google_place_id'])) {
        $order['place'] = google_place_details($order['google_place_id']);
        if (!empty($order['place']['name'])) $order['workshop_name'] = $order['place']['name'];
    } else {
        $order['place'] = null;
    }
}
unset($order);

$pageTitle = 'All Orders | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4">
        <div>
            <span class="section-kicker">Unified order register</span>
            <h1 class="section-title mb-1 mt-2">Bookings and workshop requests</h1>
            <p class="text-secondary mb-0">Every managed booking and live Google workshop request is recorded here, including completed and closed orders.</p>
        </div>
        <a class="btn btn-outline-brand rounded-pill" href="<?= e(url('admin/workshop-requests.php')) ?>"><i class="bi bi-lightning-charge" aria-hidden="true"></i> Open active request queue</a>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['All orders', (int)$totals['total'], '', 'bi-collection'],
            ['Active', (int)$totals['active'], 'active', 'bi-hourglass-split'],
            ['Completed', (int)$totals['completed'], 'completed', 'bi-check-circle'],
            ['Paid', (int)$totals['paid'], 'paid', 'bi-credit-card-2-front'],
        ] as [$label, $value, $filterValue, $icon]): ?>
        <?php
            $query = [];
            if ($filterValue === 'active' || $filterValue === 'completed') $query['condition'] = $filterValue;
            if ($filterValue === 'paid') $query['payment'] = 'paid';
            $cardUrl = url('admin/bookings.php') . ($query ? '?' . http_build_query($query) : '');
        ?>
        <div class="col-6 col-xl-3">
            <a class="stat-card text-decoration-none d-block h-100 <?= (($condition === $filterValue && $filterValue !== '') || ($payment === 'paid' && $filterValue === 'paid') || ($filterValue === '' && !$search && !$source && !$status && !$condition && !$payment)) ? 'is-active-filter' : '' ?>" href="<?= e($cardUrl) ?>">
                <div class="d-flex justify-content-between align-items-start gap-3"><div><div class="stat-card-label"><?= e($label) ?></div><div class="stat-value"><?= (int)$value ?></div></div><i class="bi <?= e($icon) ?> fs-4 text-brand" aria-hidden="true"></i></div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <form class="form-card mb-4" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4"><label class="form-label" for="booking_search">Search all orders</label><input id="booking_search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Reference, customer, phone, plate, workshop or service"></div>
            <div class="col-sm-6 col-lg-2"><label class="form-label" for="order_source">Order type</label><select id="order_source" name="source" class="form-select"><option value="">All types</option><option value="managed" <?= $source==='managed'?'selected':'' ?>>Managed booking</option><option value="live" <?= $source==='live'?'selected':'' ?>>Live workshop request</option></select></div>
            <div class="col-sm-6 col-lg-2"><label class="form-label" for="order_condition">Condition</label><select id="order_condition" name="condition" class="form-select"><option value="">Any condition</option><option value="active" <?= $condition==='active'?'selected':'' ?>>Active / unfinished</option><option value="completed" <?= $condition==='completed'?'selected':'' ?>>Completed</option><option value="closed" <?= $condition==='closed'?'selected':'' ?>>Rejected / cancelled</option></select></div>
            <div class="col-sm-6 col-lg-2"><label class="form-label" for="order_status">Status</label><select id="order_status" name="status" class="form-select"><option value="">All statuses</option><?php foreach ($allStatuses as $item): ?><option value="<?= e($item) ?>" <?= $status===$item?'selected':'' ?>><?= e($item === 'Confirmed' ? 'Approved / payment stage' : $item) ?></option><?php endforeach; ?></select></div>
            <div class="col-sm-6 col-lg-2"><label class="form-label" for="order_payment">Payment</label><select id="order_payment" name="payment" class="form-select"><option value="">Any payment</option><option value="paid" <?= $payment==='paid'?'selected':'' ?>>Paid</option><option value="unpaid" <?= $payment==='unpaid'?'selected':'' ?>>Not paid</option></select></div>
            <div class="col-12 d-flex gap-2 flex-wrap"><button class="btn btn-brand rounded-pill" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filters</button><?php if ($search || $source || $status || $condition || $payment): ?><a class="btn btn-outline-secondary rounded-pill" href="<?= e(url('admin/bookings.php')) ?>">Clear filters</a><?php endif; ?></div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3"><div><strong><?= (int)$total ?></strong> order<?= $total === 1 ? '' : 's' ?> found</div><div class="small text-secondary">Managed bookings and independent live workshop requests are shown together.</div></div>

    <?php if (!$orders): ?>
    <div class="empty-state"><i class="bi bi-calendar-x" aria-hidden="true"></i><h2 class="h4 mt-3">No orders found</h2><p class="text-secondary">Try a different filter or clear the current search.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('admin/bookings.php')) ?>">Show every order</a></div>
    <?php else: ?>
    <div class="table-card"><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">All managed bookings and live workshop requests matching the selected filters</caption><thead><tr><th scope="col">Order</th><th scope="col">Type</th><th scope="col">Customer</th><th scope="col">Vehicle</th><th scope="col">Workshop &amp; service</th><th scope="col">Appointment</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col">Action</th></tr></thead><tbody>
    <?php foreach ($orders as $order): ?>
    <?php
        $isLive = $order['source'] === 'live';
        $displayStatus = $isLive ? external_request_status_label($order['status'], $order['payment_status']) : $order['status'];
        $mapsUrl = $isLive && $order['place']
            ? safe_external_url($order['place']['maps_url'] ?? null, google_maps_fallback_url($order['google_place_id']))
            : null;
    ?>
    <tr>
        <td><strong class="text-nowrap"><?= e($order['reference']) ?></strong><div class="small text-secondary">Ordered <?= e(human_date($order['created_at'], 'j M Y, g:i A')) ?></div></td>
        <td><span class="source-label"><i class="bi <?= $isLive ? 'bi-google' : 'bi-building-check' ?>" aria-hidden="true"></i><?= $isLive ? 'Live request' : 'Managed' ?></span></td>
        <td><?= e($order['customer_name']) ?><div class="small text-secondary"><?= e($order['customer_phone'] ?: 'No phone') ?></div></td>
        <td class="text-nowrap"><?= e($order['plate_number']) ?></td>
        <td><strong><?= e($order['workshop_name']) ?></strong><div class="small text-secondary"><?= e($order['service_name']) ?></div></td>
        <td class="text-nowrap"><?= e(human_date($order['preferred_date'])) ?><div class="small text-secondary"><?= e(date('g:i A', strtotime($order['preferred_time']))) ?></div></td>
        <td><span class="badge text-bg-<?= e(badge_class(($order['payment_status']==='Paid' && $isLive && $order['status']==='Confirmed') ? 'Paid' : $order['status'])) ?>"><i class="bi <?= e(status_icon(($order['payment_status']==='Paid' && $isLive && $order['status']==='Confirmed') ? 'Paid' : $order['status'])) ?>" aria-hidden="true"></i><?= e($displayStatus) ?></span></td>
        <td><?php if ($order['payment_status']): ?><span class="badge text-bg-<?= e(badge_class($order['payment_status'])) ?>"><?= e($order['payment_status']) ?></span><?php if ($order['payment_status']==='Paid'): ?><div class="small text-secondary mt-1"><?= money($order['total_paid']) ?></div><?php endif; ?><?php elseif ($isLive && $order['status']==='Confirmed'): ?><span class="badge text-bg-warning">Payment required</span><?php else: ?><span class="small text-secondary">Not recorded</span><?php endif; ?></td>
        <td><div class="d-flex gap-2 flex-wrap">
            <?php if (!$isLive): ?><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('admin/booking-view.php?id='.(int)$order['source_id'])) ?>">Open</a>
            <?php elseif (in_array($order['status'], ['Pending','Contacted','Confirmed'], true)): ?><a class="btn btn-sm btn-outline-brand rounded-pill" href="<?= e(url('admin/workshop-requests.php?focus='.(int)$order['source_id'])) ?>">Manage</a>
            <?php endif; ?>
            <?php if ($mapsUrl): ?><a class="btn btn-sm btn-outline-dark rounded-pill" target="_blank" rel="noopener" href="<?= e($mapsUrl) ?>" aria-label="Open <?= e($order['workshop_name']) ?> in Google Maps"><i class="bi bi-map" aria-hidden="true"></i></a><?php endif; ?>
            <?php if ($isLive && $order['payment_status']==='Paid' && $order['payment_id']): ?><a class="btn btn-sm btn-outline-secondary rounded-pill" href="<?= e(url('external-receipt.php?id='.(int)$order['payment_id'])) ?>" aria-label="Open payment receipt"><i class="bi bi-receipt" aria-hidden="true"></i></a><?php endif; ?>
        </div></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div></div>
    <div class="mt-4"><?= pagination($total, $page, $perPage, 'admin/bookings.php', ['search'=>$search,'source'=>$source,'condition'=>$condition,'status'=>$status,'payment'=>$payment]) ?></div>
    <?php endif; ?>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
