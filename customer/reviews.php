<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$selectedTarget = post_string('review_target');
if ($selectedTarget === '') {
    $requestId = (int)($_GET['request_id'] ?? 0);
    $bookingId = (int)($_GET['booking_id'] ?? 0);
    if ($requestId > 0) {
        $selectedTarget = 'live:' . $requestId;
    } elseif ($bookingId > 0) {
        $selectedTarget = 'managed:' . $bookingId;
    }
}

$eligibleManaged = fetch_all(
    "SELECT b.id,b.booking_reference,w.name workshop_name,s.name service_name
     FROM bookings b
     JOIN workshops w ON w.id=b.workshop_id
     JOIN services s ON s.id=b.service_id
     LEFT JOIN reviews r ON r.booking_id=b.id
     WHERE b.user_id=? AND b.status='Completed' AND r.id IS NULL
     ORDER BY b.preferred_date DESC",
    [$uid]
);

$eligibleLive = fetch_all(
    "SELECT er.id,er.request_reference,er.google_place_id,s.name service_name
     FROM external_booking_requests er
     JOIN services s ON s.id=er.service_id
     LEFT JOIN external_request_reviews rr ON rr.external_request_id=er.id
     WHERE er.user_id=? AND er.status='Completed' AND rr.id IS NULL
     ORDER BY er.preferred_date DESC",
    [$uid]
);
foreach ($eligibleLive as &$item) {
    $place = google_place_details($item['google_place_id']);
    $item['workshop_name'] = $place['name'] ?? ('Live workshop · ' . $item['request_reference']);
}
unset($item);

$errors = [];
if (request_method('POST')) {
    verify_csrf();

    $target = post_string('review_target');
    $rating = (int)($_POST['rating'] ?? 0);
    $serviceRating = (int)($_POST['service_quality_rating'] ?? 0);
    $priceRating = (int)($_POST['price_fairness_rating'] ?? 0);
    $staffRating = (int)($_POST['staff_rating'] ?? 0);
    $title = post_string('title');
    $comment = post_string('comment');
    $recommended = !empty($_POST['recommended']) ? 1 : 0;

    $source = '';
    $recordId = 0;
    if (preg_match('/^(managed|live):(\d+)$/', $target, $matches)) {
        $source = $matches[1];
        $recordId = (int)$matches[2];
    }

    $managedBooking = null;
    $liveRequest = null;
    if ($source === 'managed' && $recordId > 0) {
        $managedBooking = fetch_one(
            "SELECT b.* FROM bookings b
             LEFT JOIN reviews r ON r.booking_id=b.id
             WHERE b.id=? AND b.user_id=? AND b.status='Completed' AND r.id IS NULL",
            [$recordId, $uid]
        );
    } elseif ($source === 'live' && $recordId > 0) {
        $liveRequest = fetch_one(
            "SELECT er.* FROM external_booking_requests er
             LEFT JOIN external_request_reviews rr ON rr.external_request_id=er.id
             WHERE er.id=? AND er.user_id=? AND er.status='Completed' AND rr.id IS NULL",
            [$recordId, $uid]
        );
    }

    if (!$managedBooking && !$liveRequest) {
        $errors[] = 'Choose a completed service that has not been reviewed yet.';
    }
    foreach ([$rating, $serviceRating, $priceRating, $staffRating] as $value) {
        if ($value < 1 || $value > 5) {
            $errors[] = 'All rating fields must be between 1 and 5.';
            break;
        }
    }
    if (strlen($title) < 3) $errors[] = 'Enter a review title with at least three characters.';
    if (strlen($comment) < 10) $errors[] = 'Write at least 10 characters about your experience.';
    if (strlen($title) > 150) $errors[] = 'The review title must be 150 characters or fewer.';
    if (strlen($comment) > 2000) $errors[] = 'The review comment must be 2,000 characters or fewer.';

    if (!$errors) {
        if ($managedBooking) {
            query(
                "INSERT INTO reviews
                 (booking_id,user_id,workshop_id,rating,service_quality_rating,price_fairness_rating,staff_rating,title,comment,recommended,status)
                 VALUES(?,?,?,?,?,?,?,?,?,?,'Pending')",
                [$recordId, $uid, $managedBooking['workshop_id'], $rating, $serviceRating, $priceRating, $staffRating, $title, $comment, $recommended]
            );
        } else {
            $place = google_place_details($liveRequest['google_place_id']);
            $workshopName = trim((string)($place['name'] ?? ''));
            if ($workshopName === '') {
                $workshopName = 'Live workshop · ' . $liveRequest['request_reference'];
            }
            query(
                "INSERT INTO external_request_reviews
                 (external_request_id,user_id,google_place_id,workshop_name,service_id,rating,service_quality_rating,price_fairness_rating,staff_rating,title,comment,recommended,status)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'Pending')",
                [$recordId, $uid, $liveRequest['google_place_id'], $workshopName, $liveRequest['service_id'], $rating, $serviceRating, $priceRating, $staffRating, $title, $comment, $recommended]
            );
        }

        flash('success', 'Thank you. Your review was submitted for administrator moderation.');
        redirect('customer/reviews.php');
    }
}

$managedReviews = fetch_all(
    "SELECT r.*,w.name workshop_name,s.name service_name,b.booking_reference reference,'Managed booking' source_label
     FROM reviews r
     JOIN workshops w ON w.id=r.workshop_id
     JOIN bookings b ON b.id=r.booking_id
     JOIN services s ON s.id=b.service_id
     WHERE r.user_id=?",
    [$uid]
);
$liveReviews = fetch_all(
    "SELECT r.*,r.workshop_name,s.name service_name,er.request_reference reference,'Live workshop request' source_label
     FROM external_request_reviews r
     JOIN external_booking_requests er ON er.id=r.external_request_id
     JOIN services s ON s.id=r.service_id
     WHERE r.user_id=?",
    [$uid]
);
$reviews = array_merge($managedReviews, $liveReviews);
usort($reviews, static fn(array $a, array $b): int => strcmp((string)$b['created_at'], (string)$a['created_at']));

$ratings = [
    'rating' => ['Overall rating', (int)($_POST['rating'] ?? 0)],
    'service_quality_rating' => ['Service quality', (int)($_POST['service_quality_rating'] ?? 0)],
    'price_fairness_rating' => ['Price fairness', (int)($_POST['price_fairness_rating'] ?? 0)],
    'staff_rating' => ['Staff service', (int)($_POST['staff_rating'] ?? 0)],
];
$eligibleCount = count($eligibleManaged) + count($eligibleLive);
$pageTitle = 'My Reviews | DH Motorsport';
$pageDescription = 'Review completed DH-managed services and completed live workshop requests.';
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
    <div class="page-heading mb-4"><div><span class="section-kicker">Completed services</span><h1 class="section-title mt-2 mb-1">Reviews</h1><p class="text-secondary mb-0">Tell us how the completed work went. Reviews are moderated before they appear in the platform.</p></div></div>

    <?php if ($eligibleCount > 0): ?>
      <div class="alert alert-warning attention-card d-flex justify-content-between align-items-center flex-wrap gap-3" role="status">
        <div><strong><i class="bi bi-star-fill me-1" aria-hidden="true"></i> Your feedback is requested</strong><div class="small"><?= $eligibleCount ?> completed service<?= $eligibleCount === 1 ? '' : 's' ?> <?= $eligibleCount === 1 ? 'is' : 'are' ?> ready for review.</div></div>
        <a class="btn btn-dark rounded-pill" href="#reviewForm">Review now</a>
      </div>
    <?php endif; ?>

    <div class="alert alert-info app-alert" role="note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> Feedback for a live Google workshop is stored as a DH Motorsport platform review. It does not change that workshop's Google rating.</div>

    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Review was not submitted.</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <?php if ($eligibleCount > 0): ?>
    <form method="post" class="form-card mb-4" id="reviewForm" data-submit-once novalidate>
        <?= csrf_field() ?>
        <div class="d-flex align-items-center gap-3 mb-4"><span class="feature-icon"><i class="bi bi-star" aria-hidden="true"></i></span><div><h2 class="h4 fw-bold mb-1">Review the completed work</h2><p class="small text-secondary mb-0">Choose the completed appointment, rate the experience and share useful feedback.</p></div></div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="review_target">Completed service <?= required_mark() ?></label>
                <select name="review_target" id="review_target" class="form-select" required>
                    <option value="">Choose completed service</option>
                    <?php if ($eligibleLive): ?><optgroup label="Live workshop requests"><?php foreach ($eligibleLive as $request): $value = 'live:' . (int)$request['id']; ?><option value="<?= e($value) ?>" <?= $selectedTarget === $value ? 'selected' : '' ?>><?= e($request['request_reference'] . ' · ' . $request['workshop_name'] . ' · ' . $request['service_name']) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
                    <?php if ($eligibleManaged): ?><optgroup label="DH-managed bookings"><?php foreach ($eligibleManaged as $booking): $value = 'managed:' . (int)$booking['id']; ?><option value="<?= e($value) ?>" <?= $selectedTarget === $value ? 'selected' : '' ?>><?= e($booking['booking_reference'] . ' · ' . $booking['workshop_name'] . ' · ' . $booking['service_name']) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
                </select>
            </div>
            <?php foreach ($ratings as $field => [$label, $selected]): ?>
            <div class="col-sm-6 col-xl-3">
                <label class="form-label" for="<?= e($field) ?>"><?= e($label) ?> <?= required_mark() ?></label>
                <select name="<?= e($field) ?>" id="<?= e($field) ?>" class="form-select" required>
                    <option value="">Choose rating</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $selected === $i ? 'selected' : '' ?>><?= $i ?>/5<?= $i === 5 ? ' — Excellent' : ($i === 1 ? ' — Poor' : '') ?></option><?php endfor; ?>
                </select>
            </div>
            <?php endforeach; ?>
            <div class="col-12">
                <label class="form-label" for="review_title">Review title <?= required_mark() ?></label>
                <input id="review_title" name="title" class="form-control" minlength="3" maxlength="150" value="<?= e($_POST['title'] ?? '') ?>" placeholder="Summarise your experience" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="review_comment">Review comment <?= required_mark() ?></label>
                <textarea id="review_comment" name="comment" class="form-control" rows="5" minlength="10" maxlength="2000" placeholder="What went well, and what could be improved?" required><?= e($_POST['comment'] ?? '') ?></textarea>
                <div class="form-text">Do not include private account, banking or identification information.</div>
            </div>
            <div class="col-12"><div class="form-check"><input type="checkbox" name="recommended" value="1" id="recommended" class="form-check-input" <?= !request_method('POST') || !empty($_POST['recommended']) ? 'checked' : '' ?>><label for="recommended" class="form-check-label">I recommend this workshop</label></div></div>
        </div>
        <button class="btn btn-brand rounded-pill mt-4" type="submit"><i class="bi bi-send-check" aria-hidden="true"></i> Submit review</button>
    </form>
    <?php elseif (!$reviews): ?>
    <div class="empty-state mb-4"><i class="bi bi-star" aria-hidden="true"></i><h2 class="h4 mt-3">No completed service to review</h2><p class="text-secondary">When an administrator marks a managed booking or live workshop request as Completed, the review form will appear here.</p><a class="btn btn-brand rounded-pill" href="<?= e(url('customer/bookings.php')) ?>">View active bookings</a></div>
    <?php endif; ?>

    <?php if ($reviews): ?>
    <div class="table-card">
        <div class="p-3 border-bottom"><h2 class="h5 fw-bold mb-0">Review history</h2></div>
        <div class="table-responsive"><table class="table align-middle"><caption class="visually-hidden">Your submitted reviews</caption><thead><tr><th scope="col">Workshop &amp; service</th><th scope="col">Source</th><th scope="col">Rating</th><th scope="col">Review</th><th scope="col">Moderation status</th><th scope="col">Date</th></tr></thead><tbody>
        <?php foreach ($reviews as $review): ?><tr><td><strong><?= e($review['workshop_name']) ?></strong><div class="small text-secondary"><?= e($review['service_name']) ?> · <?= e($review['reference']) ?></div></td><td><span class="source-label"><?= e($review['source_label']) ?></span></td><td class="text-nowrap"><i class="bi bi-star-fill text-warning" aria-hidden="true"></i> <?= (int)$review['rating'] ?>/5</td><td><strong><?= e($review['title']) ?></strong><div class="small text-secondary text-wrap"><?= e($review['comment']) ?></div></td><td><span class="badge text-bg-<?= e(badge_class($review['status'])) ?>"><i class="bi <?= e(status_icon($review['status'])) ?>" aria-hidden="true"></i><?= e($review['status']) ?></span></td><td class="text-nowrap"><?= e(human_date($review['created_at'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <?php endif; ?>
</section>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
