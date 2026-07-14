<?php
$pageTitle = $pageTitle ?? app_config('name');
$pageDescription = $pageDescription ?? 'Find and request appointments with automotive workshops across Malaysia.';
$bodyClass = trim((string)($bodyClass ?? ''));
$flashMessages = pull_flashes();
?>
<!doctype html>
<html lang="en-MY">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#08111d">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(versioned_asset('css/app.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
<div class="site-atmosphere" aria-hidden="true"><span></span><span></span><span></span></div>
<a class="skip-link" href="#mainContent">Skip to main content</a>
<?php require APP_ROOT . '/includes/navbar.php'; ?>
<main id="mainContent" tabindex="-1">
<?php if ($flashMessages): ?>
<div class="container flash-region" aria-live="polite" aria-atomic="true">
    <?php foreach ($flashMessages as $type => $messages): ?>
        <?php foreach ($messages as $message): ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible fade show app-alert" role="status">
            <div class="d-flex gap-2 align-items-start">
                <i class="bi <?= e(match ($type) {
                    'success' => 'bi-check-circle-fill',
                    'warning' => 'bi-exclamation-triangle-fill',
                    'danger' => 'bi-x-octagon-fill',
                    default => 'bi-info-circle-fill',
                }) ?>" aria-hidden="true"></i>
                <div><?= e($message) ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss notification"></button>
        </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
