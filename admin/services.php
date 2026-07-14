<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');
$errors = [];

if (request_method('POST')) {
    verify_csrf();
    $action = post_string('action');
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = post_string('name');
        $category = (int)($_POST['service_category_id'] ?? 0);
        $duration = max(15, (int)($_POST['default_duration_minutes'] ?? 60));
        $status = post_string('status', 'Active');
        if ($name === '' || !$category) $errors[] = 'Service name and category are required.';
        if (!in_array($status, ['Active', 'Inactive'], true)) $errors[] = 'Choose a valid status.';
        if (!$errors) {
            if ($id) {
                query('UPDATE services SET service_category_id=?,name=?,description=?,default_duration_minutes=?,status=? WHERE id=?', [$category, $name, post_string('description') ?: null, $duration, $status, $id]);
            } else {
                query('INSERT INTO services(service_category_id,name,description,default_duration_minutes,status) VALUES(?,?,?,?,?)', [$category, $name, post_string('description') ?: null, $duration, $status]);
            }
            flash('success', 'Service saved.');
            redirect('admin/services.php');
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        query("UPDATE services SET status=IF(status='Active','Inactive','Active') WHERE id=?", [$id]);
        flash('success', 'Service status updated.');
        redirect('admin/services.php');
    }
}

$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? fetch_one('SELECT * FROM services WHERE id=?', [$edit]) : null;
$categories = fetch_all('SELECT * FROM service_categories ORDER BY name');
$services = fetch_all(
    "SELECT s.*,c.name category_name,
            (SELECT COUNT(*) FROM workshop_services ws WHERE ws.service_id=s.id) workshop_count
     FROM services s JOIN service_categories c ON c.id=s.service_category_id
     ORDER BY s.status,c.name,s.name"
);
$form = request_method('POST') && post_string('action') === 'save' ? $_POST : ($editing ?? []);
$pageTitle = 'Manage Services | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><h1 class="section-title mb-1">Service management</h1><p class="text-secondary mb-0">Control services offered by system-managed workshops.</p></div></div>
    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Service could not be saved.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-4">
            <form method="post" class="form-card" data-submit-once novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
                <h2 class="h4 fw-bold mb-1"><?= $editing ? 'Edit service' : 'Add service' ?></h2><p class="small text-secondary mb-4">Set a default duration; each workshop manages its own price estimate.</p>
                <div class="mb-3"><label class="form-label" for="service_category_id">Category <?= required_mark() ?></label><select id="service_category_id" name="service_category_id" class="form-select" required><option value="">Choose category</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($form['service_category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label" for="service_name">Service name <?= required_mark() ?></label><input id="service_name" name="name" class="form-control" maxlength="150" required value="<?= e($form['name'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label" for="service_description">Description</label><textarea id="service_description" name="description" class="form-control" rows="4" maxlength="1000"><?= e($form['description'] ?? '') ?></textarea></div>
                <div class="row g-3"><div class="col-sm-7"><label class="form-label" for="default_duration">Default duration</label><div class="input-group"><input id="default_duration" type="number" min="15" max="1440" step="15" name="default_duration_minutes" class="form-control" value="<?= e($form['default_duration_minutes'] ?? 60) ?>"><span class="input-group-text">minutes</span></div></div><div class="col-sm-5"><label class="form-label" for="service_status">Status</label><select id="service_status" name="status" class="form-select"><option value="Active" <?= ($form['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= ($form['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div></div>
                <div class="form-actions"><button class="btn btn-brand rounded-pill" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Save service</button><?php if ($editing): ?><a href="<?= e(url('admin/services.php')) ?>" class="btn btn-outline-secondary rounded-pill">Cancel edit</a><?php endif; ?></div>
            </form>
        </div>
        <div class="col-xl-8">
            <?php if (!$services): ?><div class="empty-state"><i class="bi bi-tools" aria-hidden="true"></i><h2 class="h4 mt-3">No services configured</h2><p class="text-secondary">Use the form to add the first service.</p></div><?php else: ?>
            <div class="table-card"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-1">Available services</h2><p class="small text-secondary mb-0"><?= count($services) ?> service<?= count($services) === 1 ? '' : 's' ?></p></div></div><div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Configured services</caption><thead><tr><th scope="col">Service</th><th scope="col">Category</th><th scope="col">Duration</th><th scope="col">Workshops</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
            <?php foreach ($services as $service): ?><tr><td><strong><?= e($service['name']) ?></strong><div class="small text-secondary text-wrap"><?= e($service['description'] ?: 'No description') ?></div></td><td><?= e($service['category_name']) ?></td><td class="text-nowrap"><?= (int)$service['default_duration_minutes'] ?> min</td><td><?= (int)$service['workshop_count'] ?></td><td><span class="badge text-bg-<?= e(badge_class($service['status'])) ?>"><?= e($service['status']) ?></span></td><td><div class="table-actions"><a class="btn btn-sm btn-outline-brand" href="<?= e(url('admin/services.php?edit=' . $service['id'])) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a><form method="post" data-submit-once><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$service['id'] ?>"><button class="btn btn-sm btn-outline-dark" type="submit" data-confirm="<?= $service['status'] === 'Active' ? 'Deactivate' : 'Activate' ?> this service?"><?= $service['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button></form></div></td></tr><?php endforeach; ?>
            </tbody></table></div></div>
            <?php endif; ?>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
