<?php
function app_config(?string $key = null, mixed $default = null): mixed
{
    global $appConfig;
    return $key === null ? $appConfig : ($appConfig[$key] ?? $default);
}

function db(): PDO
{
    static $pdo = null;
    global $dbConfig;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $dbConfig['host'],
        $dbConfig['port'] ?? '3306',
        $dbConfig['dbname'],
        $dbConfig['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (PDOException $exception) {
        error_log('Database connection error: ' . $exception->getMessage());
        http_response_code(500);
        $message = app_config('environment', 'production') === 'development'
            ? 'Database connection failed. Check the local database configuration and imported schema.'
            : 'The service is temporarily unavailable. Please try again later.';
        exit($message);
    }
    return $pdo;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function detect_base_url(): string
{
    $configured = trim((string)app_config('base_url', ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(APP_ROOT);
    if ($documentRoot && $appRoot) {
        $doc = str_replace('\\', '/', $documentRoot);
        $app = str_replace('\\', '/', $appRoot);
        if (str_starts_with(strtolower($app), strtolower($doc))) {
            $relative = substr($app, strlen($doc));
            return rtrim('/' . trim($relative, '/'), '/');
        }
    }
    return '';
}

function url(string $path = ''): string
{
    static $base = null;
    $base ??= detect_base_url();
    return ($base ?: '') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function versioned_asset(string $path): string
{
    $normalized = ltrim($path, '/');
    $file = APP_ROOT . '/assets/' . $normalized;
    $version = is_file($file) ? (string)filemtime($file) : '1';
    return asset($normalized) . '?v=' . rawurlencode($version);
}

function safe_external_url(?string $value, string $fallback = '#'): string
{
    $value = trim((string)$value);
    if ($value === '' || !filter_var($value, FILTER_VALIDATE_URL)) return $fallback;
    $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $value : $fallback;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}


function safe_local_redirect_target(mixed $target, string $fallback): string
{
    if (!is_string($target)
        || !str_starts_with($target, '/')
        || str_starts_with($target, '//')
        || preg_match('/[\r\n]/', $target)
    ) {
        return $fallback;
    }
    return $target;
}

function vehicle_make_name(array $vehicle): string
{
    $storedMake = trim((string)($vehicle['make_name'] ?? ''));
    return strcasecmp($storedMake, 'Other') === 0
        ? trim((string)($vehicle['custom_make'] ?? 'Other'))
        : $storedMake;
}

function vehicle_model_name(array $vehicle): string
{
    $standard = trim((string)($vehicle['model_name'] ?? ''));
    return $standard !== '' ? $standard : trim((string)($vehicle['custom_model'] ?? ''));
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type][] = $message;
}

function pull_flashes(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function remember_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function request_method(string $method): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === strtoupper($method);
}

function post_string(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

function get_string(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row ?: null;
}

function fetch_all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function money(mixed $amount): string
{
    return app_config('currency', 'RM') . ' ' . number_format((float)$amount, 2);
}

function external_request_status_label(string $status, ?string $paymentStatus = null): string
{
    if ($status === 'Confirmed') {
        return $paymentStatus === 'Paid'
            ? 'Paid — Appointment Confirmed'
            : 'Approved — Payment Required';
    }

    return match ($status) {
        'Pending' => 'Pending Review',
        'Contacted' => 'Workshop Contacted',
        'Completed' => 'Service Completed',
        default => $status,
    };
}

function external_request_payment_due(array $request): bool
{
    return ($request['status'] ?? '') === 'Confirmed'
        && ($request['payment_status'] ?? null) !== 'Paid'
        && (float)($request['quoted_price'] ?? 0) > 0;
}

function customer_navigation_counts(int $userId): array
{
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];

    $managedActive = (int)(fetch_one(
        "SELECT COUNT(*) c FROM bookings WHERE user_id=? AND status NOT IN ('Rejected','Cancelled','Completed')",
        [$userId]
    )['c'] ?? 0);
    $externalActive = (int)(fetch_one(
        "SELECT COUNT(*) c FROM external_booking_requests WHERE user_id=? AND status NOT IN ('Rejected','Cancelled','Completed')",
        [$userId]
    )['c'] ?? 0);
    $managedPaymentDue = (int)(fetch_one(
        "SELECT COUNT(*) c FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid' WHERE b.user_id=? AND b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL",
        [$userId]
    )['c'] ?? 0);
    $externalPaymentDue = (int)(fetch_one(
        "SELECT COUNT(*) c FROM external_booking_requests r LEFT JOIN external_request_payments p ON p.external_request_id=r.id AND p.status='Paid' WHERE r.user_id=? AND r.status='Confirmed' AND r.quoted_price>0 AND p.id IS NULL",
        [$userId]
    )['c'] ?? 0);
    $reviewReady = (int)(fetch_one(
        "SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN reviews r ON r.booking_id=b.id WHERE b.user_id=? AND b.status='Completed' AND r.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests er LEFT JOIN external_request_reviews rr ON rr.external_request_id=er.id WHERE er.user_id=? AND er.status='Completed' AND rr.id IS NULL) c",
        [$userId, $userId]
    )['c'] ?? 0);

    return $cache[$userId] = [
        'bookings' => $managedActive + $externalActive,
        'payments' => $managedPaymentDue + $externalPaymentDue,
        'reviews' => $reviewReady,
    ];
}

function admin_navigation_counts(): array
{
    static $counts = null;
    if (is_array($counts)) return $counts;

    $managedActiveOrders = (int)(fetch_one(
        "SELECT COUNT(*) c FROM bookings WHERE status NOT IN ('Completed','Rejected','Cancelled')"
    )['c'] ?? 0);
    $externalActiveOrders = (int)(fetch_one(
        "SELECT COUNT(*) c FROM external_booking_requests WHERE status IN ('Pending','Contacted','Confirmed')"
    )['c'] ?? 0);
    $paymentDue = (int)(fetch_one(
        "SELECT (SELECT COUNT(*) FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id AND p.status='Paid' WHERE b.status IN ('Approved','In Progress','Ready for Collection','Completed') AND p.id IS NULL) + (SELECT COUNT(*) FROM external_booking_requests r LEFT JOIN external_request_payments ep ON ep.external_request_id=r.id AND ep.status='Paid' WHERE r.status='Confirmed' AND r.quoted_price>0 AND ep.id IS NULL) c"
    )['c'] ?? 0);
    $pendingReviews = (int)(fetch_one("SELECT (SELECT COUNT(*) FROM reviews WHERE status='Pending') + (SELECT COUNT(*) FROM external_request_reviews WHERE status='Pending') c")['c'] ?? 0);

    return $counts = [
        'bookings' => $managedActiveOrders + $externalActiveOrders,
        'requests' => $externalActiveOrders,
        'payments' => $paymentDue,
        'reviews' => $pendingReviews,
    ];
}

function badge_class(string $status): string
{
    return match ($status) {
        'Approved', 'Paid', 'Completed', 'Active', 'Confirmed' => 'success',
        'Pending', 'Reschedule Requested', 'In Progress' => 'warning',
        'Ready for Collection', 'Contacted' => 'info',
        'Rejected', 'Cancelled', 'Failed', 'Inactive' => 'danger',
        'Refunded', 'Expired' => 'secondary',
        default => 'secondary',
    };
}

function pagination(int $total, int $page, int $perPage, string $path, array $params = []): string
{
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return '';

    $page = max(1, min($pages, $page));
    $makeUrl = static function (int $target) use ($params, $path): string {
        $query = $params;
        $query['page'] = $target;
        return url($path) . '?' . http_build_query(array_filter($query, static fn($value) => $value !== '' && $value !== null));
    };

    $windowStart = max(1, $page - 2);
    $windowEnd = min($pages, $page + 2);
    $html = '<nav class="app-pagination" aria-label="Page navigation"><ul class="pagination justify-content-center flex-wrap">';
    $html .= '<li class="page-item ' . ($page <= 1 ? 'disabled' : '') . '"><a class="page-link" href="' . e($makeUrl(max(1, $page - 1))) . '" aria-label="Previous page"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="d-none d-sm-inline ms-1">Previous</span></a></li>';

    if ($windowStart > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($makeUrl(1)) . '">1</a></li>';
        if ($windowStart > 2) $html .= '<li class="page-item disabled"><span class="page-link" aria-hidden="true">…</span></li>';
    }
    for ($i = $windowStart; $i <= $windowEnd; $i++) {
        $active = $i === $page;
        $html .= '<li class="page-item ' . ($active ? 'active' : '') . '"><a class="page-link" href="' . e($makeUrl($i)) . '"' . ($active ? ' aria-current="page"' : '') . '>' . $i . '</a></li>';
    }
    if ($windowEnd < $pages) {
        if ($windowEnd < $pages - 1) $html .= '<li class="page-item disabled"><span class="page-link" aria-hidden="true">…</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . e($makeUrl($pages)) . '">' . $pages . '</a></li>';
    }

    $html .= '<li class="page-item ' . ($page >= $pages ? 'disabled' : '') . '"><a class="page-link" href="' . e($makeUrl(min($pages, $page + 1))) . '" aria-label="Next page"><span class="d-none d-sm-inline me-1">Next</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>';
    return $html . '</ul></nav>';
}

function random_reference(string $prefix): string
{
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

function is_active_path(string $needle): string
{
    return str_contains(current_path(), $needle) ? 'active' : '';
}


function status_icon(string $status): string
{
    return match ($status) {
        'Approved', 'Paid', 'Completed', 'Active', 'Confirmed' => 'bi-check-circle-fill',
        'Pending', 'Reschedule Requested', 'In Progress' => 'bi-hourglass-split',
        'Ready for Collection', 'Contacted' => 'bi-info-circle-fill',
        'Rejected', 'Cancelled', 'Failed', 'Inactive' => 'bi-x-circle-fill',
        'Refunded', 'Expired' => 'bi-dash-circle-fill',
        default => 'bi-circle-fill',
    };
}

function role_home_path(?string $role = null): string
{
    $role ??= (string)(user()['role'] ?? '');
    return $role === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php';
}

function is_safe_intended_path(string $target, string $role): bool
{
    if (!str_starts_with($target, '/') || str_starts_with($target, '//') || preg_match('/[\r\n]/', $target)) return false;
    if ($role === 'admin' && (str_contains($target, '/customer/') || str_contains($target, '/external-booking.php') || str_contains($target, '/booking.php'))) return false;
    if ($role === 'customer' && str_contains($target, '/admin/')) return false;
    return true;
}

function human_date(?string $value, string $format = 'j M Y'): string
{
    if (!$value) return '—';
    $timestamp = strtotime($value);
    return $timestamp ? date($format, $timestamp) : '—';
}

function required_mark(): string
{
    return '<span class="required-mark" aria-hidden="true">*</span><span class="visually-hidden"> required</span>';
}

function parse_lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$text) ?: [])));
}

function upload_workshop_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    if (($file['size'] ?? 0) > (int)app_config('max_upload_bytes', 2097152)) {
        throw new RuntimeException('Image must be 2 MB or smaller.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = rtrim(app_config('uploads_dir'), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
    if (!is_dir(dirname($destination))) mkdir(dirname($destination), 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save uploaded image.');
    }
    return 'uploads/workshops/' . $name;
}
