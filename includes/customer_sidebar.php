<?php $customerNavCounts = customer_navigation_counts((int)user()['id']); ?>
<aside class="sidebar" aria-label="Customer account navigation">
  <div class="sidebar-profile">
    <span class="sidebar-avatar" aria-hidden="true"><i class="bi bi-person"></i></span>
    <div><strong><?= e(user()['name']) ?></strong><small>Customer account</small></div>
  </div>
  <nav class="sidebar-nav" aria-label="Customer pages">
    <a class="<?= is_active_path('/customer/dashboard.php') ?>" href="<?= e(url('customer/dashboard.php')) ?>"><i class="bi bi-grid" aria-hidden="true"></i><span>Dashboard</span></a>
    <a class="<?= is_active_path('/customer/vehicles') || is_active_path('/customer/vehicle-') ?>" href="<?= e(url('customer/vehicles.php')) ?>"><i class="bi bi-car-front" aria-hidden="true"></i><span>My vehicles</span></a>
    <a class="<?= is_active_path('/customer/bookings') || is_active_path('/customer/booking-') || is_active_path('/customer/workshop-requests.php') ?>" href="<?= e(url('customer/bookings.php')) ?>"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Bookings</span><?php if ($customerNavCounts['bookings'] > 0): ?><span class="sidebar-count" aria-label="<?= (int)$customerNavCounts['bookings'] ?> active bookings"><?= (int)$customerNavCounts['bookings'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/compare.php') ?>" href="<?= e(url('compare.php')) ?>"><i class="bi bi-columns-gap" aria-hidden="true"></i><span>Compare workshops</span></a>
    <a class="<?= is_active_path('/customer/favorites.php') ?>" href="<?= e(url('customer/favorites.php')) ?>"><i class="bi bi-heart" aria-hidden="true"></i><span>Favourites</span></a>
    <a class="<?= is_active_path('/customer/payments.php') || is_active_path('/customer/payment-create.php') || is_active_path('/customer/external-payment-create.php') ?>" href="<?= e(url('customer/payments.php')) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i><span>Payments</span><?php if ($customerNavCounts['payments'] > 0): ?><span class="sidebar-count sidebar-count-warning" aria-label="<?= (int)$customerNavCounts['payments'] ?> payments required"><?= (int)$customerNavCounts['payments'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/customer/subscriptions.php') ?>" href="<?= e(url('customer/subscriptions.php')) ?>"><i class="bi bi-gem" aria-hidden="true"></i><span>Subscription</span></a>
    <a class="<?= is_active_path('/customer/reviews.php') ?>" href="<?= e(url('customer/reviews.php')) ?>"><i class="bi bi-star" aria-hidden="true"></i><span>Reviews</span><?php if ($customerNavCounts['reviews'] > 0): ?><span class="sidebar-count" aria-label="<?= (int)$customerNavCounts['reviews'] ?> reviews ready"><?= (int)$customerNavCounts['reviews'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/customer/profile.php') ?>" href="<?= e(url('customer/profile.php')) ?>"><i class="bi bi-person-gear" aria-hidden="true"></i><span>Profile &amp; security</span></a>
  </nav>
</aside>
