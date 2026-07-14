<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$booking = fetch_one(
    "SELECT b.*,u.name customer_name,u.email customer_email,u.phone customer_phone,
            w.name workshop_name,s.name service_name,v.plate_number,v.custom_make,v.custom_model,
            mk.name make_name,md.name model_name,
            p.id payment_id,p.status payment_status,p.total_paid
     FROM bookings b
     JOIN users u ON u.id=b.user_id
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     JOIN vehicles v ON v.id=b.vehicle_id
     JOIN vehicle_makes mk ON mk.id=v.vehicle_make_id
     LEFT JOIN vehicle_models md ON md.id=v.vehicle_model_id
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.id=?",
    [$id]
);
if (!$booking) {
    http_response_code(404);
    exit('Booking not found.');
}

$errors = [];
if (request_method('POST')) {
    verify_csrf();
    $newStatus = post_string('status');
    $remarks = post_string('admin_remarks');
    $newDate = post_string('preferred_date') ?: $booking['preferred_date'];
    $newTime = post_string('preferred_time') ?: substr($booking['preferred_time'], 0, 5);
    $finalInput = post_string('final_price');
    $appointmentChanged = $newDate !== $booking['preferred_date']
        || substr($newTime, 0, 5) !== substr($booking['preferred_time'], 0, 5);

    if (!in_array($newStatus, BOOKING_STATUSES, true)) $errors[] = 'Choose a valid status.';
    if ($message = validate_date_value($newDate, $appointmentChanged)) $errors[] = $message;
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $newTime)) $errors[] = 'Choose a valid appointment time.';
    if ($finalInput !== '' && (!is_numeric($finalInput) || (float)$finalInput < 0)) $errors[] = 'Final price must be zero or greater.';

    if (!$errors) {
        try {
            db()->beginTransaction();

            if ($appointmentChanged && !in_array($newStatus, ['Rejected', 'Cancelled'], true)) {
                $slot = fetch_one(
                    "SELECT * FROM workshop_availability
                     WHERE workshop_id=? AND slot_date=? AND start_time=? AND status='Available'
                     FOR UPDATE",
                    [(int)$booking['workshop_id'], $newDate, $newTime]
                );
                $used = (int)(fetch_one(
                    "SELECT COUNT(*) c FROM bookings
                     WHERE workshop_id=? AND preferred_date=? AND preferred_time=?
                       AND id<>? AND status NOT IN ('Rejected','Cancelled')",
                    [(int)$booking['workshop_id'], $newDate, $newTime, $id]
                )['c'] ?? 0);
                if (!$slot || $used >= (int)$slot['capacity']) {
                    throw new RuntimeException('SLOT_UNAVAILABLE');
                }
            }

            query(
                'UPDATE bookings SET status=?,admin_remarks=?,preferred_date=?,preferred_time=?,final_price=? WHERE id=?',
                [
                    $newStatus,
                    $remarks ?: null,
                    $newDate,
                    $newTime,
                    $finalInput !== '' ? (float)$finalInput : null,
                    $id,
                ]
            );
            query(
                'INSERT INTO booking_status_logs(booking_id,changed_by,from_status,to_status,remarks) VALUES(?,?,?,?,?)',
                [$id, (int)user()['id'], $booking['status'], $newStatus, $remarks ?: 'Updated by administrator.']
            );
            db()->commit();
            flash('success', 'Booking updated.');
            redirect('admin/booking-view.php?id=' . $id);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) db()->rollBack();
            if ($exception->getMessage() === 'SLOT_UNAVAILABLE') {
                $errors[] = 'The selected replacement slot is unavailable or already at capacity.';
            } else {
                error_log('Admin booking update error: ' . $exception->getMessage());
                $errors[] = 'The booking could not be updated.';
            }
        }
    }
}

$logs = fetch_all(
    "SELECT l.*,u.name changed_by_name
     FROM booking_status_logs l
     LEFT JOIN users u ON u.id=l.changed_by
     WHERE l.booking_id=?
     ORDER BY l.created_at DESC",
    [$id]
);
$pageTitle = 'Admin Booking ' . $booking['booking_reference'];
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <a href="<?= e(url('admin/bookings.php')) ?>" class="small"><i class="bi bi-arrow-left"></i> Back</a>
    <h1 class="section-title mt-2"><?= e($booking['booking_reference']) ?></h1>
    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Booking could not be updated.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="form-card">
                <h2 class="h5 fw-bold">Customer and appointment</h2>
                <div class="row g-3">
                    <div class="col-md-6"><div class="small text-secondary">Customer</div><strong><?= e($booking['customer_name']) ?></strong><div><?= e($booking['customer_email']) ?></div><div><?= e($booking['customer_phone']) ?></div></div>
                    <div class="col-md-6"><div class="small text-secondary">Vehicle</div><strong><?= e($booking['plate_number']) ?></strong><div><?= e(trim(vehicle_make_name($booking) . ' ' . vehicle_model_name($booking))) ?></div></div>
                    <div class="col-md-6"><div class="small text-secondary">Workshop</div><strong><?= e($booking['workshop_name']) ?></strong></div>
                    <div class="col-md-6"><div class="small text-secondary">Service</div><strong><?= e($booking['service_name']) ?></strong></div>
                    <div class="col-12"><div class="small text-secondary">Problem</div><p><?= e($booking['problem_description'] ?: 'No details supplied.') ?></p></div>
                </div>
            </div>
            <form method="post" class="form-card mt-4" data-submit-once novalidate>
                <?= csrf_field() ?>
                <h2 class="h5 fw-bold">Update booking</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="booking_status">Status <?= required_mark() ?></label><select id="booking_status" name="status" class="form-select" required><?php foreach (BOOKING_STATUSES as $status): ?><option value="<?= e($status) ?>" <?= ($_POST['status'] ?? $booking['status']) === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-3"><label class="form-label" for="preferred_date">Date <?= required_mark() ?></label><input id="preferred_date" type="date" name="preferred_date" class="form-control" value="<?= e($_POST['preferred_date'] ?? $booking['preferred_date']) ?>" required></div>
                    <div class="col-md-3"><label class="form-label" for="preferred_time">Time <?= required_mark() ?></label><input id="preferred_time" type="time" name="preferred_time" class="form-control" value="<?= e($_POST['preferred_time'] ?? substr($booking['preferred_time'], 0, 5)) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="final_price">Final price (RM)</label><input id="final_price" type="number" min="0" step="0.01" name="final_price" class="form-control" value="<?= e($_POST['final_price'] ?? $booking['final_price']) ?>"><div class="form-text">Leave blank until a final amount is confirmed.</div></div>
                    <div class="col-12"><label class="form-label" for="admin_remarks">Customer update / administrator remarks</label><textarea id="admin_remarks" name="admin_remarks" class="form-control" rows="4" maxlength="2000"><?= e($_POST['admin_remarks'] ?? $booking['admin_remarks']) ?></textarea></div>
                </div>
                <div class="form-text mt-2">When changing the appointment, select a slot already created in the workshop schedule.</div>
                <button class="btn btn-brand rounded-pill mt-3" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Save booking update</button>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="form-card mb-4">
                <h2 class="h5 fw-bold">Payment</h2>
                <?php if ($booking['payment_id']): ?>
                    <div class="d-flex justify-content-between"><span>Status</span><span class="badge text-bg-<?= badge_class($booking['payment_status']) ?>"><?= e($booking['payment_status']) ?></span></div>
                    <div class="d-flex justify-content-between mt-2"><span>Total</span><strong><?= money($booking['total_paid']) ?></strong></div>
                    <a class="btn btn-outline-brand rounded-pill mt-3" href="<?= e(url('receipt.php?id=' . $booking['payment_id'])) ?>">Open receipt</a>
                <?php else: ?><p class="text-secondary mb-0">No payment recorded.</p><?php endif; ?>
            </div>
            <div class="form-card">
                <h2 class="h5 fw-bold">Status history</h2>
                <?php foreach ($logs as $log): ?>
                    <div class="border-start border-3 ps-3 pb-3"><strong><?= e($log['to_status']) ?></strong><div class="small text-secondary"><?= e(date('j M Y, g:i A', strtotime($log['created_at']))) ?> · <?= e($log['changed_by_name'] ?? 'System') ?></div><div class="small"><?= e($log['remarks']) ?></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
