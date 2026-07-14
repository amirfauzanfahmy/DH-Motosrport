<?php $adminNavCounts = admin_navigation_counts(); ?>
<aside class="sidebar" aria-label="Administrator navigation">
  <div class="sidebar-profile">
    <span class="sidebar-avatar" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
    <div><strong><?= e(user()['name']) ?></strong><small>Administrator</small></div>
  </div>
  <nav class="sidebar-nav" aria-label="Administration pages">
    <a class="<?= is_active_path('/admin/dashboard.php') ?>" href="<?= e(url('admin/dashboard.php')) ?>"><i class="bi bi-grid" aria-hidden="true"></i><span>Dashboard</span></a>
    <a class="<?= is_active_path('/admin/workshop') && !is_active_path('/admin/workshop-requests.php') ?>" href="<?= e(url('admin/workshops.php')) ?>"><i class="bi bi-buildings" aria-hidden="true"></i><span>Workshops</span></a>
    <a class="<?= is_active_path('/admin/services.php') ?>" href="<?= e(url('admin/services.php')) ?>"><i class="bi bi-tools" aria-hidden="true"></i><span>Services</span></a>
    <a class="<?= is_active_path('/admin/bookings') || is_active_path('/admin/booking-') ?>" href="<?= e(url('admin/bookings.php')) ?>"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Bookings</span><?php if ($adminNavCounts['bookings'] > 0): ?><span class="sidebar-count" aria-label="<?= (int)$adminNavCounts['bookings'] ?> active orders"><?= (int)$adminNavCounts['bookings'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/admin/workshop-requests.php') ?>" href="<?= e(url('admin/workshop-requests.php')) ?>"><i class="bi bi-geo-alt" aria-hidden="true"></i><span>Active requests</span><?php if ($adminNavCounts['requests'] > 0): ?><span class="sidebar-count sidebar-count-warning" aria-label="<?= (int)$adminNavCounts['requests'] ?> workshop requests need attention"><?= (int)$adminNavCounts['requests'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/admin/payments.php') ?>" href="<?= e(url('admin/payments.php')) ?>"><i class="bi bi-credit-card" aria-hidden="true"></i><span>Payments</span><?php if ($adminNavCounts['payments'] > 0): ?><span class="sidebar-count sidebar-count-warning" aria-label="<?= (int)$adminNavCounts['payments'] ?> payments required"><?= (int)$adminNavCounts['payments'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/admin/customers.php') ?>" href="<?= e(url('admin/customers.php')) ?>"><i class="bi bi-people" aria-hidden="true"></i><span>Customers</span></a>
    <a class="<?= is_active_path('/admin/reviews.php') ?>" href="<?= e(url('admin/reviews.php')) ?>"><i class="bi bi-star" aria-hidden="true"></i><span>Reviews</span><?php if ($adminNavCounts['reviews'] > 0): ?><span class="sidebar-count" aria-label="<?= (int)$adminNavCounts['reviews'] ?> reviews pending"><?= (int)$adminNavCounts['reviews'] ?></span><?php endif; ?></a>
    <a class="<?= is_active_path('/admin/subscriptions.php') ?>" href="<?= e(url('admin/subscriptions.php')) ?>"><i class="bi bi-gem" aria-hidden="true"></i><span>Subscriptions</span></a>
    <a class="<?= is_active_path('/admin/reports.php') ?>" href="<?= e(url('admin/reports.php')) ?>"><i class="bi bi-bar-chart" aria-hidden="true"></i><span>Reports</span></a>
  </nav>
</aside>
