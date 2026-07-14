<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['workshop_id'] ?? 0);
$workshop = fetch_one('SELECT id,name FROM workshops WHERE id=?', [$id]);
if (!$workshop) {
    http_response_code(404);
    exit('Workshop not found.');
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$errors = [];
if (request_method('POST')) {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'save_hours') {
        $hourRows = [];
        foreach ($days as $day) {
            $closed = !empty($_POST['closed'][$day]);
            $open = $closed ? null : trim((string)($_POST['open'][$day] ?? '09:00'));
            $close = $closed ? null : trim((string)($_POST['close'][$day] ?? '18:00'));
            if (!$closed && (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $open) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $close) || $open >= $close)) {
                $errors[] = "Enter valid opening and closing times for {$day}.";
            }
            $hourRows[$day] = [$open, $close, $closed ? 1 : 0];
        }
        if (!$errors) {
            foreach ($hourRows as $day => [$open, $close, $closed]) {
                query(
                    "INSERT INTO workshop_opening_hours(workshop_id,day_of_week,open_time,close_time,is_closed)
                     VALUES(?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE open_time=VALUES(open_time),close_time=VALUES(close_time),is_closed=VALUES(is_closed)",
                    [$id, $day, $open, $close, $closed]
                );
            }
            flash('success', 'Opening hours updated.');
            redirect('admin/workshop-availability.php?id=' . $id);
        }
    } elseif ($action === 'add_slot') {
        $date = post_string('slot_date');
        $start = post_string('start_time');
        $end = post_string('end_time');
        $capacity = max(1, min(20, (int)($_POST['capacity'] ?? 1)));
        if ($message = validate_date_value($date, true)) $errors[] = $message;
        if ($start === '' || $end === '' || $start >= $end) $errors[] = 'Enter a valid start and end time.';
        if (!$errors) {
            try {
                query(
                    "INSERT INTO workshop_availability(workshop_id,slot_date,start_time,end_time,capacity,status)
                     VALUES(?,?,?,?,?,'Available')",
                    [$id, $date, $start, $end, $capacity]
                );
                flash('success', 'Availability slot added.');
                redirect('admin/workshop-availability.php?id=' . $id);
            } catch (PDOException $exception) {
                $errors[] = 'This workshop already has a slot at that date and start time.';
            }
        }
    } elseif ($action === 'delete_slot') {
        $slot = (int)($_POST['slot_id'] ?? 0);
        $slotRow = fetch_one(
            "SELECT wa.id,
                    (SELECT COUNT(*) FROM bookings b WHERE b.workshop_id=wa.workshop_id
                     AND b.preferred_date=wa.slot_date AND b.preferred_time=wa.start_time
                     AND b.status NOT IN ('Rejected','Cancelled')) used_slots
             FROM workshop_availability wa WHERE wa.id=? AND wa.workshop_id=?",
            [$slot, $id]
        );
        if ($slotRow && (int)$slotRow['used_slots'] === 0) {
            query('DELETE FROM workshop_availability WHERE id=? AND workshop_id=?', [$slot, $id]);
            flash('success', 'Availability slot removed.');
        } else {
            flash('danger', 'A slot with active bookings cannot be removed. Block it instead.');
        }
        redirect('admin/workshop-availability.php?id=' . $id);
    } elseif ($action === 'toggle_slot') {
        $slot = (int)($_POST['slot_id'] ?? 0);
        query("UPDATE workshop_availability SET status=IF(status='Available','Blocked','Available') WHERE id=? AND workshop_id=?", [$slot, $id]);
        flash('success', 'Slot status changed.');
        redirect('admin/workshop-availability.php?id=' . $id);
    }
}

$hours = fetch_all(
    "SELECT * FROM workshop_opening_hours WHERE workshop_id=?
     ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')",
    [$id]
);
$hoursBy = [];
foreach ($hours as $hour) $hoursBy[$hour['day_of_week']] = $hour;
$slots = fetch_all(
    "SELECT wa.*,
            (SELECT COUNT(*) FROM bookings b WHERE b.workshop_id=wa.workshop_id
             AND b.preferred_date=wa.slot_date AND b.preferred_time=wa.start_time
             AND b.status NOT IN ('Rejected','Cancelled')) used_slots
     FROM workshop_availability wa
     WHERE wa.workshop_id=? AND wa.slot_date>=CURDATE()
     ORDER BY wa.slot_date,wa.start_time",
    [$id]
);
$pageTitle = 'Workshop Schedule | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('admin/workshops.php')) ?>">Workshops</a></li><li class="breadcrumb-item"><a href="<?= e(url('admin/workshop-edit.php?id=' . $id)) ?>"><?= e($workshop['name']) ?></a></li><li class="breadcrumb-item active" aria-current="page">Schedule</li></ol></nav>
    <div class="page-heading mb-4"><div><h1 class="section-title mb-1"><?= e($workshop['name']) ?> schedule</h1><p class="text-secondary mb-0">Manage public opening hours and capacity-controlled booking slots.</p></div><a class="btn btn-outline-brand rounded-pill" href="<?= e(url('admin/workshop-edit.php?id=' . $id)) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit workshop</a></div>

    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Schedule could not be saved.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-7">
            <form method="post" class="form-card" data-submit-once>
                <?= csrf_field() ?><input type="hidden" name="action" value="save_hours"><input type="hidden" name="workshop_id" value="<?= $id ?>">
                <h2 class="h4 fw-bold mb-1">Opening hours</h2><p class="small text-secondary mb-3">Mark a day closed or provide a valid opening and closing time.</p>
                <div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Workshop opening hours by day</caption><thead><tr><th scope="col">Day</th><th scope="col">Opens</th><th scope="col">Closes</th><th scope="col">Closed all day</th></tr></thead><tbody>
                <?php foreach ($days as $day):
                    $hour = $hoursBy[$day] ?? ['open_time' => '09:00:00', 'close_time' => '18:00:00', 'is_closed' => 0];
                    $key = strtolower($day);
                ?>
                <tr><th scope="row"><?= e($day) ?></th><td><label class="visually-hidden" for="open_<?= e($key) ?>"><?= e($day) ?> opening time</label><input id="open_<?= e($key) ?>" type="time" name="open[<?= e($day) ?>]" class="form-control" value="<?= e(substr((string)$hour['open_time'], 0, 5)) ?>"></td><td><label class="visually-hidden" for="close_<?= e($key) ?>"><?= e($day) ?> closing time</label><input id="close_<?= e($key) ?>" type="time" name="close[<?= e($day) ?>]" class="form-control" value="<?= e(substr((string)$hour['close_time'], 0, 5)) ?>"></td><td class="text-center"><input id="closed_<?= e($key) ?>" class="form-check-input" type="checkbox" name="closed[<?= e($day) ?>]" value="1" <?= $hour['is_closed'] ? 'checked' : '' ?>><label class="visually-hidden" for="closed_<?= e($key) ?>">Closed on <?= e($day) ?></label></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
                <button class="btn btn-brand rounded-pill" type="submit"><i class="bi bi-clock-history" aria-hidden="true"></i> Save opening hours</button>
            </form>
        </div>
        <div class="col-xl-5">
            <form method="post" class="form-card" data-submit-once novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="add_slot"><input type="hidden" name="workshop_id" value="<?= $id ?>">
                <h2 class="h4 fw-bold mb-1">Add appointment slot</h2><p class="small text-secondary mb-4">Capacity controls how many bookings may use the same start time.</p>
                <div class="row g-3"><div class="col-12"><label class="form-label" for="slot_date">Date <?= required_mark() ?></label><input id="slot_date" type="date" name="slot_date" min="<?= date('Y-m-d') ?>" class="form-control" value="<?= e($_POST['slot_date'] ?? '') ?>" required></div><div class="col-sm-6"><label class="form-label" for="start_time">Start time <?= required_mark() ?></label><input id="start_time" type="time" name="start_time" class="form-control" value="<?= e($_POST['start_time'] ?? '') ?>" required></div><div class="col-sm-6"><label class="form-label" for="end_time">End time <?= required_mark() ?></label><input id="end_time" type="time" name="end_time" class="form-control" value="<?= e($_POST['end_time'] ?? '') ?>" required></div><div class="col-12"><label class="form-label" for="capacity">Concurrent booking capacity</label><input id="capacity" type="number" name="capacity" min="1" max="20" value="<?= e($_POST['capacity'] ?? 1) ?>" class="form-control"></div></div>
                <button class="btn btn-outline-brand rounded-pill mt-4" type="submit"><i class="bi bi-plus-circle" aria-hidden="true"></i> Add slot</button>
            </form>
        </div>
    </div>

    <div class="table-card mt-4"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-1">Upcoming slots</h2><p class="small text-secondary mb-0">Block a slot to prevent new bookings without deleting its history.</p></div></div>
        <?php if (!$slots): ?><div class="empty-state border-0 rounded-0"><i class="bi bi-calendar-plus" aria-hidden="true"></i><h3 class="h5 mt-3">No future slots</h3><p class="text-secondary">Use the form above to add appointment availability.</p></div><?php else: ?>
        <div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Upcoming appointment slots</caption><thead><tr><th scope="col">Date</th><th scope="col">Time</th><th scope="col">Used / capacity</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
        <?php foreach ($slots as $slot): ?><tr><td class="text-nowrap"><?= e(human_date($slot['slot_date'], 'D, j M Y')) ?></td><td class="text-nowrap"><?= e(date('g:i A', strtotime($slot['start_time'])) . '–' . date('g:i A', strtotime($slot['end_time']))) ?></td><td><?= (int)$slot['used_slots'] ?> / <?= (int)$slot['capacity'] ?></td><td><span class="badge text-bg-<?= $slot['status'] === 'Available' ? 'success' : 'secondary' ?>"><?= e($slot['status']) ?></span></td><td><div class="table-actions"><form method="post" data-submit-once><?= csrf_field() ?><input type="hidden" name="action" value="toggle_slot"><input type="hidden" name="workshop_id" value="<?= $id ?>"><input type="hidden" name="slot_id" value="<?= (int)$slot['id'] ?>"><button class="btn btn-sm btn-outline-dark" type="submit"><?= $slot['status'] === 'Available' ? 'Block' : 'Reopen' ?></button></form><form method="post" data-submit-once><?= csrf_field() ?><input type="hidden" name="action" value="delete_slot"><input type="hidden" name="workshop_id" value="<?= $id ?>"><input type="hidden" name="slot_id" value="<?= (int)$slot['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Delete this unused slot?" <?= (int)$slot['used_slots'] > 0 ? 'disabled title="A slot with bookings cannot be deleted"' : '' ?>>Delete</button></form></div></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
