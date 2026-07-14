<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (!is_customer()) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}
if (!request_method('POST')) {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verify_csrf();
$bookingId = (int)($_POST['booking_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$serviceRating = (int)($_POST['service_quality_rating'] ?? $rating);
$priceRating = (int)($_POST['price_fairness_rating'] ?? $rating);
$staffRating = (int)($_POST['staff_rating'] ?? $rating);
$title = post_string('title');
$comment = post_string('comment');

$ratings = [$rating, $serviceRating, $priceRating, $staffRating];
if (array_filter($ratings, fn(int $value): bool => $value < 1 || $value > 5)
    || strlen($title) < 3
    || strlen($title) > 150
    || strlen($comment) < 10
    || strlen($comment) > 5000) {
    http_response_code(422);
    echo json_encode(['error' => 'Enter valid 1–5 ratings, a short title and a review of at least 10 characters.']);
    exit;
}

try {
    db()->beginTransaction();
    $booking = fetch_one(
        "SELECT b.* FROM bookings b
         WHERE b.id=? AND b.user_id=? AND b.status='Completed'
         FOR UPDATE",
        [$bookingId, (int)user()['id']]
    );
    $alreadyReviewed = $booking ? fetch_one('SELECT id FROM reviews WHERE booking_id=?', [$bookingId]) : null;
    if (!$booking || $alreadyReviewed) {
        throw new RuntimeException('NOT_ELIGIBLE');
    }

    query(
        "INSERT INTO reviews(
            booking_id,user_id,workshop_id,rating,service_quality_rating,
            price_fairness_rating,staff_rating,title,comment,recommended,status
         ) VALUES(?,?,?,?,?,?,?,?,?,?,'Pending')",
        [
            $bookingId,
            (int)user()['id'],
            (int)$booking['workshop_id'],
            $rating,
            $serviceRating,
            $priceRating,
            $staffRating,
            $title,
            $comment,
            !empty($_POST['recommended']),
        ]
    );
    db()->commit();
    echo json_encode(['success' => true, 'message' => 'Review submitted for moderation']);
} catch (Throwable $exception) {
    if (db()->inTransaction()) db()->rollBack();
    if ($exception->getMessage() === 'NOT_ELIGIBLE') {
        http_response_code(422);
        echo json_encode(['error' => 'Booking is not eligible for another review']);
        exit;
    }
    error_log('Review submission error: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'The review could not be saved.']);
}
