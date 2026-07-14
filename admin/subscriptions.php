<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');
$errors = [];

if (request_method('POST')) {
    verify_csrf();
    $action = post_string('action');
    if ($action === 'save_plan') {
        $id = (int)($_POST['id'] ?? 0);
        $name = post_string('plan_name');
        $priceInput = post_string('price');
        $price = is_numeric($priceInput) ? (float)$priceInput : -1;
        $cycle = post_string('billing_cycle', 'Monthly');
        $discountInput = post_string('discount_percentage', '0');
        $discount = is_numeric($discountInput) ? (float)$discountInput : -1;
        $status = post_string('status', 'Active');
        $priority = max(1, (int)($_POST['priority_level'] ?? 1));

        if ($name === '') $errors[] = 'Plan name is required.';
        if ($price < 0) $errors[] = 'Price must be zero or greater.';
        if ($discount < 0 || $discount > 100) $errors[] = 'Discount must be between 0 and 100 percent.';
        if (!in_array($cycle, ['Monthly', 'Yearly'], true)) $errors[] = 'Choose a valid billing cycle.';
        if (!in_array($status, ['Active', 'Inactive'], true)) $errors[] = 'Choose a valid plan status.';

        if (!$errors) {
            $args = [$name, post_string('description') ?: null, $price, $cycle, $discount, $priority, post_string('benefits'), $status];
            if ($id) {
                $args[] = $id;
                query('UPDATE subscription_plans SET plan_name=?,description=?,price=?,billing_cycle=?,discount_percentage=?,priority_level=?,benefits=?,status=? WHERE id=?', $args);
            } else {
                query('INSERT INTO subscription_plans(plan_name,description,price,billing_cycle,discount_percentage,priority_level,benefits,status) VALUES(?,?,?,?,?,?,?,?)', $args);
            }
            flash('success', 'Subscription plan saved.');
            redirect('admin/subscriptions.php');
        }
    } elseif ($action === 'cancel_subscription') {
        $id = (int)($_POST['id'] ?? 0);
        query("UPDATE user_subscriptions SET status='Cancelled' WHERE id=? AND status='Active'", [$id]);
        flash('success', 'Customer subscription cancelled.');
        redirect('admin/subscriptions.php');
    }
}

$edit = (int)($_GET['edit'] ?? 0);
$editing = $edit ? fetch_one('SELECT * FROM subscription_plans WHERE id=?', [$edit]) : null;
$plans = fetch_all(
    "SELECT sp.*,
            (SELECT COUNT(*) FROM user_subscriptions us
             WHERE us.subscription_plan_id=sp.id AND us.status='Active' AND us.ends_at>NOW()) active_count
     FROM subscription_plans sp ORDER BY priority_level,plan_name"
);
$subscriptions = fetch_all(
    "SELECT us.*,u.name customer_name,u.email,sp.plan_name
     FROM user_subscriptions us
     JOIN users u ON u.id=us.user_id
     JOIN subscription_plans sp ON sp.id=us.subscription_plan_id
     ORDER BY us.created_at DESC LIMIT 100"
);
$revenue = (float)(fetch_one('SELECT COALESCE(SUM(amount_paid),0) c FROM user_subscriptions')['c'] ?? 0);
$form = request_method('POST') && post_string('action') === 'save_plan' ? $_POST : ($editing ?? []);
$pageTitle = 'Subscription Management | DH Motorsport';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><h1 class="section-title mb-1">Subscriptions</h1><p class="text-secondary mb-0">Manage demonstration plan benefits, discounts and customer memberships.</p></div><div class="stat-card compact-stat"><span class="small text-secondary">Recorded revenue</span><strong><?= money($revenue) ?></strong></div></div>

    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Plan could not be saved.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-4">
            <form method="post" class="form-card" data-submit-once novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="save_plan"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
                <h2 class="h4 fw-bold mb-1"><?= $editing ? 'Edit plan' : 'Add plan' ?></h2><p class="small text-secondary mb-4">Activation and payments are clearly labelled as an academic demonstration.</p>
                <div class="mb-3"><label class="form-label" for="plan_name">Plan name <?= required_mark() ?></label><input id="plan_name" name="plan_name" class="form-control" maxlength="100" value="<?= e($form['plan_name'] ?? '') ?>" required></div>
                <div class="mb-3"><label class="form-label" for="plan_description">Description</label><textarea id="plan_description" name="description" class="form-control" rows="3" maxlength="1000"><?= e($form['description'] ?? '') ?></textarea></div>
                <div class="row g-3">
                    <div class="col-sm-6"><label class="form-label" for="plan_price">Price (RM) <?= required_mark() ?></label><input id="plan_price" type="number" min="0" step="0.01" name="price" class="form-control" value="<?= e($form['price'] ?? '') ?>" required></div>
                    <div class="col-sm-6"><label class="form-label" for="billing_cycle">Billing cycle</label><select id="billing_cycle" name="billing_cycle" class="form-select"><option value="Monthly" <?= ($form['billing_cycle'] ?? 'Monthly') === 'Monthly' ? 'selected' : '' ?>>Monthly</option><option value="Yearly" <?= ($form['billing_cycle'] ?? '') === 'Yearly' ? 'selected' : '' ?>>Yearly</option></select></div>
                    <div class="col-sm-6"><label class="form-label" for="discount_percentage">Discount (%)</label><input id="discount_percentage" type="number" min="0" max="100" step="0.01" name="discount_percentage" class="form-control" value="<?= e($form['discount_percentage'] ?? 0) ?>"></div>
                    <div class="col-sm-6"><label class="form-label" for="priority_level">Priority level</label><input id="priority_level" type="number" min="1" max="999" name="priority_level" class="form-control" value="<?= e($form['priority_level'] ?? 1) ?>"></div>
                </div>
                <div class="my-3"><label class="form-label" for="benefits">Benefits</label><textarea id="benefits" name="benefits" rows="5" class="form-control" placeholder="Enter one benefit per line."><?= e($form['benefits'] ?? '') ?></textarea><div class="form-text">One benefit per line keeps customer plan cards easy to scan.</div></div>
                <div class="mb-3"><label class="form-label" for="plan_status">Status</label><select id="plan_status" name="status" class="form-select"><option value="Active" <?= ($form['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= ($form['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                <div class="form-actions"><button class="btn btn-brand rounded-pill" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Save plan</button><?php if ($editing): ?><a class="btn btn-outline-secondary rounded-pill" href="<?= e(url('admin/subscriptions.php')) ?>">Cancel edit</a><?php endif; ?></div>
            </form>
        </div>
        <div class="col-xl-8">
            <div class="row g-3 mb-4">
                <?php if (!$plans): ?><div class="col-12"><div class="empty-state"><i class="bi bi-gem" aria-hidden="true"></i><h2 class="h4 mt-3">No plans configured</h2><p class="text-secondary">Use the form to create the first plan.</p></div></div><?php endif; ?>
                <?php foreach ($plans as $plan): ?><div class="col-md-6 col-xxl-4"><article class="feature-card"><div class="d-flex justify-content-between align-items-start gap-2"><span class="feature-icon"><i class="bi bi-gem" aria-hidden="true"></i></span><span class="badge text-bg-<?= e(badge_class($plan['status'])) ?>"><?= e($plan['status']) ?></span></div><h3 class="h5 fw-bold mt-3 mb-1"><?= e($plan['plan_name']) ?></h3><div class="h4 mb-1"><?= money($plan['price']) ?><small class="text-secondary fs-6">/<?= e(strtolower($plan['billing_cycle'])) ?></small></div><p class="small text-secondary"><?= e($plan['discount_percentage']) ?>% discount · <?= (int)$plan['active_count'] ?> active customer<?= (int)$plan['active_count'] === 1 ? '' : 's' ?></p><a class="btn btn-sm btn-outline-brand" href="<?= e(url('admin/subscriptions.php?edit=' . $plan['id'])) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit plan</a></article></div><?php endforeach; ?>
            </div>

            <div class="table-card"><div class="table-card-header"><div><h2 class="h5 fw-bold mb-1">Customer subscriptions</h2><p class="small text-secondary mb-0">Latest 100 subscription records.</p></div></div>
                <?php if (!$subscriptions): ?><div class="empty-state border-0 rounded-0"><i class="bi bi-people" aria-hidden="true"></i><h3 class="h5 mt-3">No customer subscriptions</h3></div><?php else: ?>
                <div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Customer subscription records</caption><thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Plan</th><th scope="col">Period</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
                <?php foreach ($subscriptions as $subscription): ?><tr><td class="fw-bold text-nowrap"><?= e($subscription['subscription_reference']) ?></td><td><?= e($subscription['customer_name']) ?><div class="small text-secondary"><?= e($subscription['email']) ?></div></td><td><?= e($subscription['plan_name']) ?></td><td class="text-nowrap"><?= e(human_date($subscription['starts_at']) . '–' . human_date($subscription['ends_at'])) ?></td><td><?= money($subscription['amount_paid']) ?></td><td><span class="badge text-bg-<?= e(badge_class($subscription['status'])) ?>"><?= e($subscription['status']) ?></span></td><td><?php if ($subscription['status'] === 'Active'): ?><form method="post" data-submit-once><?= csrf_field() ?><input type="hidden" name="action" value="cancel_subscription"><input type="hidden" name="id" value="<?= (int)$subscription['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Cancel this customer subscription?">Cancel</button></form><?php endif; ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
