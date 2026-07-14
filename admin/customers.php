<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

if (request_method('POST')) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if ($id !== (int)user()['id']) {
        query("UPDATE users SET status=IF(status='Active','Inactive','Active') WHERE id=? AND role='customer'", [$id]);
        flash('success', 'Customer account status updated.');
    }
    redirect('admin/customers.php');
}

$search = get_string('search');
$params = [];
$where = "u.role='customer'";
if ($search !== '') {
    $term = '%' . $search . '%';
    $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params = [$term, $term, $term];
}

$customers = fetch_all(
    "SELECT u.*,
            (SELECT COUNT(*) FROM vehicles v WHERE v.user_id=u.id) vehicle_count,
            (SELECT COUNT(*) FROM bookings b WHERE b.user_id=u.id) booking_count,
            (SELECT COALESCE(SUM(total_paid),0) FROM payments p WHERE p.user_id=u.id AND p.status='Paid') total_spent
     FROM users u
     WHERE $where
     ORDER BY u.created_at DESC",
    $params
);

$pageTitle = 'Customer Management';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
    <?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
    <section class="dashboard-main">
        <div class="page-heading mb-4">
            <div>
                <nav aria-label="Breadcrumb"><ol class="breadcrumb small mb-2"><li class="breadcrumb-item"><a href="<?= e(url('admin/dashboard.php')) ?>">Admin</a></li><li class="breadcrumb-item active" aria-current="page">Customers</li></ol></nav>
                <h1 class="section-title mb-1">Customer management</h1>
                <p class="text-secondary mb-0">Review account activity, saved vehicles, bookings and paid totals.</p>
            </div>
            <div class="stat-card compact-stat"><span class="stat-label">Matching customers</span><strong><?= count($customers) ?></strong></div>
        </div>

        <div class="form-card mb-3">
            <form class="row g-3 align-items-end" method="get" role="search">
                <div class="col-lg-6">
                    <label class="form-label" for="customer_search">Search customers</label>
                    <input id="customer_search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Name, email address or phone number">
                </div>
                <div class="col-auto"><button class="btn btn-outline-brand" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Search</button></div>
                <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-outline-dark" href="<?= e(url('admin/customers.php')) ?>">Clear</a></div><?php endif; ?>
            </form>
        </div>

        <?php if (!$customers): ?>
            <div class="empty-state" role="status"><i class="bi bi-people" aria-hidden="true"></i><h2>No customers found</h2><p><?= $search !== '' ? 'Try a different name, email address or phone number.' : 'Registered customer accounts will appear here.' ?></p></div>
        <?php else: ?>
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <caption class="visually-hidden">Registered customer accounts</caption>
                        <thead><tr><th scope="col">Customer</th><th scope="col">Contact</th><th scope="col">Vehicles</th><th scope="col">Bookings</th><th scope="col">Paid total</th><th scope="col">Status</th><th scope="col">Joined</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td class="fw-bold"><?= e($customer['name']) ?></td>
                                <td><a href="mailto:<?= e($customer['email']) ?>"><?= e($customer['email']) ?></a><div class="small text-secondary"><?= e($customer['phone'] ?: 'No phone recorded') ?></div></td>
                                <td><?= (int)$customer['vehicle_count'] ?></td>
                                <td><?= (int)$customer['booking_count'] ?></td>
                                <td><?= money($customer['total_spent']) ?></td>
                                <td><span class="badge text-bg-<?= badge_class($customer['status']) ?>"><i class="bi <?= e(status_icon($customer['status'])) ?>" aria-hidden="true"></i> <?= e($customer['status']) ?></span></td>
                                <td><?= e(human_date($customer['created_at'])) ?></td>
                                <td>
                                    <form method="post" data-no-overlay="true">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$customer['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark" data-confirm="<?= $customer['status'] === 'Active' ? 'Deactivate this customer account?' : 'Activate this customer account?' ?>"><?= $customer['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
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
