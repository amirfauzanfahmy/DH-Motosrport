<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

if (request_method('POST')) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $workshop = fetch_one('SELECT id, status FROM workshops WHERE id=?', [$id]);

    if ($workshop) {
        $newStatus = $workshop['status'] === 'Active' ? 'Inactive' : 'Active';
        query('UPDATE workshops SET status=? WHERE id=?', [$newStatus, $id]);
        flash('success', 'Workshop status updated.');
    }

    redirect('admin/workshops.php');
}

$search = get_string('search');
$params = [];
$where = '1=1';
if ($search !== '') {
    $where = '(w.name LIKE ? OR w.city LIKE ? OR w.neighborhood LIKE ? OR w.specialization LIKE ?)';
    $term = '%' . $search . '%';
    $params = [$term, $term, $term, $term];
}

$workshops = fetch_all(
    "SELECT w.*,
            COALESCE(r.avg_rating, 0) avg_rating,
            COALESCE(r.review_count, 0) review_count,
            (SELECT COUNT(*) FROM bookings b WHERE b.workshop_id=w.id) booking_count,
            (SELECT COUNT(*) FROM workshop_services ws WHERE ws.workshop_id=w.id AND ws.status='Active') service_count
     FROM workshops w
     LEFT JOIN (
         SELECT workshop_id, ROUND(AVG(rating), 1) avg_rating, COUNT(*) review_count
         FROM reviews
         WHERE status='Approved'
         GROUP BY workshop_id
     ) r ON r.workshop_id=w.id
     WHERE $where
     ORDER BY FIELD(w.status, 'Active', 'Inactive'), w.city, w.name",
    $params
);

$pageTitle = 'Manage Workshops';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
    <?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
    <section class="dashboard-main">
        <div class="page-heading mb-4">
            <div>
                <nav aria-label="Breadcrumb"><ol class="breadcrumb small mb-2"><li class="breadcrumb-item"><a href="<?= e(url('admin/dashboard.php')) ?>">Admin</a></li><li class="breadcrumb-item active" aria-current="page">Workshops</li></ol></nav>
                <h1 class="section-title mb-1">Workshop management</h1>
                <p class="text-secondary mb-0">Manage database workshops, expertise, services, prices and availability.</p>
            </div>
            <a class="btn btn-brand rounded-pill" href="<?= e(url('admin/workshop-create.php')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add workshop</a>
        </div>

        <div class="form-card mb-3">
            <form class="row g-3 align-items-end" method="get" role="search">
                <div class="col-lg-6">
                    <label class="form-label" for="workshop_search">Search workshops</label>
                    <input id="workshop_search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Name, city, area or specialization">
                </div>
                <div class="col-auto"><button class="btn btn-outline-brand" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Search</button></div>
                <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-outline-dark" href="<?= e(url('admin/workshops.php')) ?>">Clear</a></div><?php endif; ?>
            </form>
        </div>

        <?php if (!$workshops): ?>
            <div class="empty-state" role="status">
                <i class="bi bi-buildings" aria-hidden="true"></i>
                <h2>No workshops found</h2>
                <p><?= $search !== '' ? 'Try a different workshop name, city, area or specialization.' : 'Add the first database-managed workshop to begin.' ?></p>
                <a class="btn btn-brand rounded-pill" href="<?= e(url('admin/workshop-create.php')) ?>">Add workshop</a>
            </div>
        <?php else: ?>
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <caption class="visually-hidden">Database-managed workshops and their current status</caption>
                        <thead><tr><th scope="col">Workshop</th><th scope="col">Location</th><th scope="col">Specialization</th><th scope="col">Services</th><th scope="col">Bookings</th><th scope="col">Rating</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($workshops as $workshop): ?>
                            <tr>
                                <td><strong><?= e($workshop['name']) ?></strong><div class="small text-secondary"><?= e($workshop['phone'] ?: 'No phone recorded') ?></div></td>
                                <td><?= e(trim($workshop['neighborhood'] . ', ' . $workshop['city'], ', ')) ?></td>
                                <td><?= e($workshop['specialization'] ?: 'General automotive services') ?></td>
                                <td><?= (int)$workshop['service_count'] ?></td>
                                <td><?= (int)$workshop['booking_count'] ?></td>
                                <td><span aria-label="<?= number_format((float)$workshop['avg_rating'], 1) ?> out of 5 from <?= (int)$workshop['review_count'] ?> reviews"><?= number_format((float)$workshop['avg_rating'], 1) ?> <span class="text-secondary">(<?= (int)$workshop['review_count'] ?>)</span></span></td>
                                <td><span class="badge text-bg-<?= badge_class($workshop['status']) ?>"><i class="bi <?= e(status_icon($workshop['status'])) ?>" aria-hidden="true"></i> <?= e($workshop['status']) ?></span></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                                        <a class="btn btn-sm btn-outline-brand" href="<?= e(url('admin/workshop-edit.php?id=' . $workshop['id'])) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                        <form method="post" data-no-overlay="true">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$workshop['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-dark" data-confirm="<?= $workshop['status'] === 'Active' ? 'Deactivate this workshop?' : 'Activate this workshop?' ?>"><?= $workshop['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
