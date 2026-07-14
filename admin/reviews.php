<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('admin');

if (request_method('POST')) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $source = post_string('source');
    $newStatus = post_string('status');

    if ($id > 0 && in_array($newStatus, REVIEW_STATUSES, true)) {
        if ($source === 'live') {
            query('UPDATE external_request_reviews SET status=? WHERE id=?', [$newStatus, $id]);
        } elseif ($source === 'managed') {
            query('UPDATE reviews SET status=? WHERE id=?', [$newStatus, $id]);
        }
        flash('success', 'Review moderation status updated.');
    }
    redirect('admin/reviews.php' . (get_string('status') !== '' ? '?status=' . rawurlencode(get_string('status')) : ''));
}

$status = get_string('status');
$params = [];
$where = '1=1';
if ($status !== '' && in_array($status, REVIEW_STATUSES, true)) {
    $where = 'r.status=?';
    $params[] = $status;
} else {
    $status = '';
}

$managedReviews = fetch_all(
    "SELECT r.*,u.name customer_name,w.name workshop_name,s.name service_name,b.booking_reference reference,'managed' source,'Managed booking' source_label
     FROM reviews r
     JOIN users u ON u.id=r.user_id
     JOIN workshops w ON w.id=r.workshop_id
     JOIN bookings b ON b.id=r.booking_id
     JOIN services s ON s.id=b.service_id
     WHERE {$where}",
    $params
);
$liveReviews = fetch_all(
    "SELECT r.*,u.name customer_name,r.workshop_name,s.name service_name,er.request_reference reference,'live' source,'Live workshop request' source_label
     FROM external_request_reviews r
     JOIN users u ON u.id=r.user_id
     JOIN external_booking_requests er ON er.id=r.external_request_id
     JOIN services s ON s.id=r.service_id
     WHERE {$where}",
    $params
);
$reviews = array_merge($managedReviews, $liveReviews);
$statusOrder = ['Pending' => 0, 'Approved' => 1, 'Rejected' => 2];
usort($reviews, static function (array $a, array $b) use ($statusOrder): int {
    $statusCompare = ($statusOrder[$a['status']] ?? 9) <=> ($statusOrder[$b['status']] ?? 9);
    return $statusCompare !== 0 ? $statusCompare : strcmp((string)$b['created_at'], (string)$a['created_at']);
});

$pageTitle = 'Review Moderation';
$pageDescription = 'Moderate reviews from completed managed bookings and completed live workshop requests.';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
    <?php require APP_ROOT . '/includes/admin_sidebar.php'; ?>
    <section class="dashboard-main">
        <div class="page-heading mb-4">
            <div>
                <nav aria-label="Breadcrumb"><ol class="breadcrumb small mb-2"><li class="breadcrumb-item"><a href="<?= e(url('admin/dashboard.php')) ?>">Admin</a></li><li class="breadcrumb-item active" aria-current="page">Reviews</li></ol></nav>
                <h1 class="section-title mb-1">Review moderation</h1>
                <p class="text-secondary mb-0">Moderate feedback from completed DH-managed bookings and completed live workshop requests.</p>
            </div>
            <div class="stat-card compact-stat"><span class="stat-label">Shown reviews</span><strong><?= count($reviews) ?></strong></div>
        </div>

        <div class="alert alert-info app-alert" role="note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> Reviews for live Google workshops are DH Motorsport platform feedback only and do not modify Google ratings.</div>

        <div class="form-card mb-3">
            <form class="row g-3 align-items-end" method="get">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label" for="review_status">Moderation status</label>
                    <select id="review_status" name="status" class="form-select">
                        <option value="">All statuses</option>
                        <?php foreach (REVIEW_STATUSES as $reviewStatus): ?><option value="<?= e($reviewStatus) ?>" <?= $status === $reviewStatus ? 'selected' : '' ?>><?= e($reviewStatus) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-outline-brand" type="submit">Apply filter</button></div>
                <?php if ($status !== ''): ?><div class="col-auto"><a class="btn btn-outline-dark" href="<?= e(url('admin/reviews.php')) ?>">Clear</a></div><?php endif; ?>
            </form>
        </div>

        <?php if (!$reviews): ?>
            <div class="empty-state" role="status"><i class="bi bi-chat-square-check" aria-hidden="true"></i><h2>No reviews found</h2><p><?= $status !== '' ? 'No reviews currently have this moderation status.' : 'Customer reviews will appear here after a completed service.' ?></p></div>
        <?php else: ?>
            <div class="d-grid gap-3">
                <?php foreach ($reviews as $review): ?>
                    <article class="form-card">
                        <div class="d-flex justify-content-between gap-3 flex-wrap">
                            <div>
                                <div class="d-flex gap-2 flex-wrap align-items-center">
                                  <span class="badge text-bg-<?= badge_class($review['status']) ?>"><i class="bi <?= e(status_icon($review['status'])) ?>" aria-hidden="true"></i> <?= e($review['status']) ?></span>
                                  <span class="source-label"><i class="bi <?= $review['source'] === 'live' ? 'bi-google' : 'bi-building-check' ?>" aria-hidden="true"></i><?= e($review['source_label']) ?></span>
                                </div>
                                <h2 class="h5 fw-bold mt-2 mb-1"><?= e($review['title']) ?></h2>
                                <p class="small text-secondary mb-0"><?= e($review['customer_name']) ?> · <?= e($review['workshop_name']) ?> · <?= e($review['service_name']) ?> · <?= e($review['reference']) ?></p>
                            </div>
                            <div class="rating-box" aria-label="Overall rating <?= (int)$review['rating'] ?> out of 5"><?= (int)$review['rating'] ?>/5</div>
                        </div>
                        <p class="mt-3 mb-2"><?= nl2br(e($review['comment'])) ?></p>
                        <p class="small text-secondary mb-3">Service <?= (int)$review['service_quality_rating'] ?>/5 · Price <?= (int)$review['price_fairness_rating'] ?>/5 · Staff <?= (int)$review['staff_rating'] ?>/5 · <?= $review['recommended'] ? 'Customer recommends this workshop' : 'Customer did not recommend this workshop' ?></p>
                        <div class="d-flex flex-wrap gap-2" aria-label="Review moderation actions">
                            <?php foreach ([['Approved', 'btn-success', 'Approve'], ['Rejected', 'btn-outline-danger', 'Reject'], ['Pending', 'btn-outline-dark', 'Return to pending']] as [$target, $class, $label]): ?>
                                <form method="post" data-no-overlay="true">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$review['id'] ?>">
                                    <input type="hidden" name="source" value="<?= e($review['source']) ?>">
                                    <input type="hidden" name="status" value="<?= e($target) ?>">
                                    <button type="submit" class="btn btn-sm <?= e($class) ?>" <?= $review['status'] === $target ? 'disabled aria-disabled="true"' : '' ?>><?= e($label) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
