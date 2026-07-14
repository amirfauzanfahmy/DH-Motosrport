<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$id = (int)($_GET['id'] ?? 0);
$booking = fetch_one(
    "SELECT b.*,w.name workshop_name,w.address workshop_address,w.phone workshop_phone,
            s.name service_name,v.plate_number,v.custom_make,v.custom_model,mk.name make_name,
            md.name model_name,p.id payment_id,p.status payment_status,r.id review_id
     FROM bookings b
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     JOIN vehicles v ON v.id=b.vehicle_id
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     LEFT JOIN payments p ON p.booking_id=b.id
     LEFT JOIN reviews r ON r.booking_id=b.id
     WHERE b.id=? AND b.user_id=?",
    [$id, $uid]
);

if (!$booking) {
    http_response_code(404);
    $pageTitle = 'Booking not found | DH Motorsport';
    require APP_ROOT . '/includes/header.php';
    echo '<section class="py-5"><div class="container"><div class="empty-state"><i class="bi bi-calendar-x" aria-hidden="true"></i><h1 class="h3 mt-3">Booking not found</h1><p class="text-secondary">This booking does not exist or does not belong to your account.</p><a class="btn btn-brand rounded-pill" href="' . e(url('customer/bookings.php')) . '">Back to my bookings</a></div></div></section>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}

if (request_method('POST')) {
    verify_csrf();
    if (post_string('action') === 'cancel' && in_array($booking['status'], ['Pending', 'Approved', 'Reschedule Requested'], true)) {
        query("UPDATE bookings SET status='Cancelled' WHERE id=? AND user_id=?", [$id, $uid]);
        query(
            "INSERT INTO booking_status_logs(booking_id,changed_by,from_status,to_status,remarks)
             VALUES(?,?,?,'Cancelled','Cancelled by customer.')",
            [$id, $uid, $booking['status']]
        );
        flash('success', 'Booking cancelled.');
        redirect('customer/booking-view.php?id=' . $id);
    }
}

$logs = fetch_all(
    "SELECT l.*,u.name changed_by_name
     FROM booking_status_logs l
     LEFT JOIN users u ON u.id=l.changed_by
     WHERE l.booking_id=? ORDER BY l.created_at DESC",
    [$id]
);

$canPay = in_array($booking['status'], ['Approved', 'In Progress', 'Ready for Collection', 'Completed'], true) && !$booking['payment_id'];
$canCancel = in_array($booking['status'], ['Pending', 'Approved', 'Reschedule Requested'], true);
$pageTitle = 'Booking ' . $booking['booking_reference'] . ' | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('customer/bookings.php')) ?>">Bookings</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($booking['booking_reference']) ?></li></ol></nav>
    <div class="page-heading mb-4">
        <div><div class="small text-secondary">Booking reference</div><h1 class="section-title mb-2"><?= e($booking['booking_reference']) ?></h1><span class="badge text-bg-<?= e(badge_class($booking['status'])) ?> fs-6"><i class="bi <?= e(status_icon($booking['status'])) ?>" aria-hidden="true"></i><?= e($booking['status']) ?></span></div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($canPay): ?><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/payment-create.php?booking_id=' . $id)) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i> Record demo payment</a><?php endif; ?>
            <?php if ($booking['payment_id']): ?><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('receipt.php?id=' . $booking['payment_id'])) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> View receipt</a><?php endif; ?>
            <?php if ($booking['status'] === 'Completed' && !$booking['review_id']): ?><a class="btn btn-outline-dark rounded-pill" href="<?= e(url('customer/reviews.php?booking_id=' . $id)) ?>"><i class="bi bi-star" aria-hidden="true"></i> Write review</a><?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <article class="form-card">
                <h2 class="h4 fw-bold mb-4">Appointment details</h2>
                <dl class="detail-grid mb-0">
                    <div><dt>Workshop</dt><dd><strong><?= e($booking['workshop_name']) ?></strong><span><?= e($booking['workshop_address']) ?></span></dd></div>
                    <div><dt>Vehicle</dt><dd><strong><?= e($booking['plate_number']) ?></strong><span><?= e(trim(vehicle_make_name($booking) . ' ' . vehicle_model_name($booking))) ?></span></dd></div>
                    <div><dt>Service</dt><dd><strong><?= e($booking['service_name']) ?></strong></dd></div>
                    <div><dt>Date and time</dt><dd><strong><?= e(human_date($booking['preferred_date']) . ' · ' . date('g:i A', strtotime($booking['preferred_time']))) ?></strong></dd></div>
                    <div><dt>Estimated price</dt><dd><strong><?= money($booking['estimated_price']) ?></strong><span>Estimate only until confirmed.</span></dd></div>
                    <div><dt>Final price</dt><dd><strong><?= $booking['final_price'] !== null ? money($booking['final_price']) : 'Not confirmed' ?></strong></dd></div>
                    <div class="detail-grid-full"><dt>Problem or notes</dt><dd><?= nl2br(e($booking['problem_description'] ?: 'No additional details supplied.')) ?></dd></div>
                </dl>
                <?php if ($booking['admin_remarks']): ?><div class="alert alert-info mt-4 mb-0"><strong>Workshop update:</strong> <?= nl2br(e($booking['admin_remarks'])) ?></div><?php endif; ?>

                <?php if ($canCancel): ?>
                <div class="border-top mt-4 pt-4">
                    <form method="post" data-submit-once>
                        <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
                        <button class="btn btn-outline-danger rounded-pill" type="submit" data-confirm="Cancel this booking? This action cannot be undone."><i class="bi bi-x-circle" aria-hidden="true"></i> Cancel booking</button>
                    </form>
                </div>
                <?php endif; ?>
            </article>
        </div>
        <div class="col-lg-5">
            <aside class="form-card">
                <h2 class="h4 fw-bold mb-3">Status history</h2>
                <?php if (!$logs): ?><p class="text-secondary mb-0">No status updates have been recorded.</p><?php else: ?>
                <ol class="status-timeline list-unstyled mb-0">
                    <?php foreach ($logs as $log): ?>
                    <li><span class="timeline-icon text-bg-<?= e(badge_class($log['to_status'])) ?>"><i class="bi <?= e(status_icon($log['to_status'])) ?>" aria-hidden="true"></i></span><div><strong><?= e($log['to_status']) ?></strong><div class="small text-secondary"><?= e(human_date($log['created_at'], 'j M Y, g:i A')) ?><?= $log['changed_by_name'] ? ' · ' . e($log['changed_by_name']) : '' ?></div><?php if ($log['remarks']): ?><p class="small mb-0 mt-1"><?= e($log['remarks']) ?></p><?php endif; ?></div></li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
