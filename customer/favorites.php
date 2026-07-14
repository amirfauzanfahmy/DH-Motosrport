<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');
$uid = (int)user()['id'];

if (request_method('POST')) {
    verify_csrf();
    $workshopId = (int)($_POST['workshop_id'] ?? 0);
    query('DELETE FROM favorites WHERE user_id=? AND workshop_id=?', [$uid, $workshopId]);
    flash('success', 'Workshop removed from favorites.');
    redirect('customer/favorites.php');
}

$workshops = fetch_all(
    "SELECT w.*,
            COALESCE(r.average_rating,0) average_rating,
            COALESCE(r.review_count,0) review_count,
            COALESCE(i.image_path,'assets/images/workshop-default.svg') primary_image
     FROM favorites f
     JOIN workshops w ON w.id=f.workshop_id
     LEFT JOIN (
         SELECT workshop_id, ROUND(AVG(rating),1) average_rating, COUNT(*) review_count
         FROM reviews WHERE status='Approved' GROUP BY workshop_id
     ) r ON r.workshop_id=w.id
     LEFT JOIN workshop_images i ON i.workshop_id=w.id AND i.is_primary=1
     WHERE f.user_id=?
     ORDER BY f.created_at DESC",
    [$uid]
);

$pageTitle = 'Favorite Workshops';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
    <?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
    <section class="dashboard-main">
        <div class="page-heading mb-4">
            <div>
                <nav aria-label="Breadcrumb"><ol class="breadcrumb small mb-2"><li class="breadcrumb-item"><a href="<?= e(url('customer/dashboard.php')) ?>">My account</a></li><li class="breadcrumb-item active" aria-current="page">Favorites</li></ol></nav>
                <h1 class="section-title mb-1">Favorite workshops</h1>
                <p class="text-secondary mb-0">Keep database-managed workshops ready for future bookings.</p>
            </div>
            <a href="<?= e(url('search.php')) ?>" class="btn btn-brand rounded-pill"><i class="bi bi-search" aria-hidden="true"></i> Find workshops</a>
        </div>

        <?php if (!$workshops): ?>
            <div class="empty-state" role="status">
                <i class="bi bi-heart" aria-hidden="true"></i>
                <h2>No favorite workshops yet</h2>
                <p>Save a database workshop from its details page so it is easier to find later.</p>
                <a href="<?= e(url('search.php')) ?>" class="btn btn-brand rounded-pill">Search workshops</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($workshops as $workshop): ?>
                    <div class="col-xl-6">
                        <article class="feature-card p-0 overflow-hidden h-100">
                            <img src="<?= e(url($workshop['primary_image'])) ?>" alt="<?= e($workshop['name']) ?> workshop" loading="lazy" style="width:100%;height:230px;object-fit:cover">
                            <div class="p-4">
                                <div class="d-flex justify-content-between gap-3 align-items-start">
                                    <div>
                                        <h2 class="h4 fw-bold mb-1"><?= e($workshop['name']) ?></h2>
                                        <p class="text-secondary mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e(trim($workshop['neighborhood'] . ', ' . $workshop['city'], ', ')) ?></p>
                                    </div>
                                    <div class="rating-box" aria-label="Rating <?= number_format((float)$workshop['average_rating'], 1) ?> out of 5 from <?= (int)$workshop['review_count'] ?> reviews"><?= number_format((float)$workshop['average_rating'], 1) ?></div>
                                </div>
                                <p><?= e($workshop['specialization'] ?: 'General automotive services') ?></p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-brand rounded-pill" href="<?= e(url('workshop.php?id=' . $workshop['id'])) ?>">View details</a>
                                    <a class="btn btn-outline-brand rounded-pill" href="<?= e(url('booking.php?workshop_id=' . $workshop['id'])) ?>">Book</a>
                                    <form method="post" data-no-overlay="true">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="workshop_id" value="<?= (int)$workshop['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger rounded-pill" data-confirm="Remove <?= e($workshop['name']) ?> from favorites?" aria-label="Remove <?= e($workshop['name']) ?> from favorites"><i class="bi bi-heartbreak" aria-hidden="true"></i> Remove</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
