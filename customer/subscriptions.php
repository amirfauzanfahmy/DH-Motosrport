<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');
$uid = (int)user()['id'];

if (request_method('POST')) {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'subscribe') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $plan = fetch_one("SELECT * FROM subscription_plans WHERE id=? AND status='Active'", [$planId]);
        if ($plan) {
            query("UPDATE user_subscriptions SET status='Cancelled' WHERE user_id=? AND status='Active'", [$uid]);
            $end = $plan['billing_cycle'] === 'Yearly' ? date('Y-m-d H:i:s', strtotime('+1 year')) : date('Y-m-d H:i:s', strtotime('+1 month'));
            query(
                "INSERT INTO user_subscriptions(user_id,subscription_plan_id,subscription_reference,starts_at,ends_at,status,amount_paid,payment_method,auto_renew)
                 VALUES(?,?,?,NOW(),?,'Active',?,'Online Banking',0)",
                [$uid, $planId, random_reference('SUB'), $end, $plan['price']]
            );
            flash('success', 'Demo subscription activated.');
        }
    } elseif ($action === 'cancel') {
        $subscriptionId = (int)($_POST['subscription_id'] ?? 0);
        query("UPDATE user_subscriptions SET status='Cancelled' WHERE id=? AND user_id=? AND status='Active'", [$subscriptionId, $uid]);
        flash('success', 'Subscription cancelled.');
    }

    redirect('customer/subscriptions.php');
}

$plans = fetch_all("SELECT * FROM subscription_plans WHERE status='Active' ORDER BY priority_level");
$active = fetch_one(
    "SELECT us.*,sp.plan_name,sp.discount_percentage,sp.benefits
     FROM user_subscriptions us
     JOIN subscription_plans sp ON sp.id=us.subscription_plan_id
     WHERE us.user_id=? AND us.status='Active' AND us.ends_at>NOW()
     ORDER BY us.ends_at DESC LIMIT 1",
    [$uid]
);

$pageTitle = 'Subscriptions';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
    <?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
    <section class="dashboard-main">
        <div class="page-heading mb-4">
            <div>
                <nav aria-label="Breadcrumb"><ol class="breadcrumb small mb-2"><li class="breadcrumb-item"><a href="<?= e(url('customer/dashboard.php')) ?>">My account</a></li><li class="breadcrumb-item active" aria-current="page">Subscriptions</li></ol></nav>
                <h1 class="section-title mb-1">Subscription plans</h1>
                <p class="text-secondary mb-0">Compare demonstration plans for service discounts and booking priority.</p>
            </div>
        </div>

        <div class="alert alert-info" role="note"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Plan activation is an academic simulation. No real recurring payment or automatic renewal occurs.</div>

        <?php if ($active): ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-3" role="status">
                <div><strong><?= e($active['plan_name']) ?></strong> is active until <?= e(human_date($active['ends_at'])) ?> and applies a <?= e($active['discount_percentage']) ?>% demonstration discount.</div>
                <form method="post" data-no-overlay="true">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="subscription_id" value="<?= (int)$active['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-pill" data-confirm="Cancel this subscription plan?">Cancel plan</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (!$plans): ?>
            <div class="empty-state" role="status"><i class="bi bi-gem" aria-hidden="true"></i><h2>No plans available</h2><p>Active subscription plans will appear here when an administrator publishes them.</p></div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($plans as $plan): $isCurrent = $active && (int)$active['subscription_plan_id'] === (int)$plan['id']; ?>
                    <div class="col-lg-4">
                        <article class="feature-card d-flex flex-column h-100 <?= $isCurrent ? 'border-warning' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <span class="feature-icon"><i class="bi bi-gem" aria-hidden="true"></i></span>
                                <?php if ($isCurrent): ?><span class="badge text-bg-warning">Current plan</span><?php endif; ?>
                            </div>
                            <h2 class="h4 fw-bold mt-3"><?= e($plan['plan_name']) ?></h2>
                            <p class="text-secondary"><?= e($plan['description']) ?></p>
                            <div class="display-6 fw-bold"><?= money($plan['price']) ?><span class="fs-6 text-secondary">/<?= e(strtolower($plan['billing_cycle'])) ?></span></div>
                            <ul class="list-unstyled my-3">
                                <?php foreach (parse_lines($plan['benefits']) as $benefit): ?><li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2" aria-hidden="true"></i><?= e($benefit) ?></li><?php endforeach; ?>
                            </ul>
                            <div class="mt-auto">
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="subscribe">
                                    <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                                    <button type="submit" class="btn <?= $isCurrent ? 'btn-outline-dark' : 'btn-brand' ?> w-100 rounded-pill" <?= $isCurrent ? 'disabled aria-disabled="true"' : '' ?> data-confirm="<?= $isCurrent ? '' : 'Activate this demonstration subscription plan?' ?>"><?= $isCurrent ? 'Current plan' : 'Activate demo plan' ?></button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
