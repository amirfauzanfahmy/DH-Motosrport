<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');
require_role('customer');

// Legacy route retained so old bookmarks and links continue to work. Customer
// workshop requests are now displayed inside the unified Bookings page.
if (request_method('POST')) {
    verify_csrf();
    $uid = (int)user()['id'];
    $id = (int)($_POST['id'] ?? $_POST['request_id'] ?? 0);
    $request = fetch_one('SELECT id,status FROM external_booking_requests WHERE id=? AND user_id=?', [$id, $uid]);
    if ($request && in_array($request['status'], ['Pending','Contacted'], true)) {
        query("UPDATE external_booking_requests SET status='Cancelled' WHERE id=? AND user_id=?", [$id, $uid]);
        flash('success', 'Workshop appointment request cancelled.');
    }
}
redirect('customer/bookings.php?view=requests');
