<?php
const BOOKING_STATUSES = [
    'Pending', 'Approved', 'Rejected', 'Reschedule Requested',
    'In Progress', 'Ready for Collection', 'Completed', 'Cancelled'
];
const EXTERNAL_BOOKING_STATUSES = ['Pending', 'Contacted', 'Confirmed', 'Rejected', 'Cancelled', 'Completed'];
const PAYMENT_STATUSES = ['Pending', 'Paid', 'Failed', 'Refunded'];
const REVIEW_STATUSES = ['Pending', 'Approved', 'Rejected'];
const USER_ROLES = ['admin', 'customer'];
const PRIORITIES = [
    'best_match' => 'Best overall match',
    'lowest_price' => 'Lowest estimated price',
    'highest_rating' => 'Highest customer rating',
    'closest' => 'Closest workshop',
    'specialized' => 'Specialized expertise',
    'earliest' => 'Earliest availability',
];
