<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_role('customer');

$uid = (int)user()['id'];
$id = (int)($_GET['id'] ?? 0);
$vehicle = fetch_one('SELECT * FROM vehicles WHERE id=? AND user_id=?', [$id, $uid]);
if (!$vehicle) {
    http_response_code(404);
    exit('Vehicle not found.');
}
$makes = fetch_all('SELECT id,name FROM vehicle_makes ORDER BY CASE WHEN name="Other" THEN 1 ELSE 0 END, name');
$errors = [];

if (request_method('POST')) {
    verify_csrf();
    $makeId = (int)($_POST['make_id'] ?? 0);
    $modelRaw = post_string('model_id');
    $modelId = ctype_digit($modelRaw) && (int)$modelRaw > 0 ? (int)$modelRaw : null;
    $customMake = post_string('custom_make');
    $customModel = post_string('custom_model');
    $plate = strtoupper(post_string('plate_number'));
    $year = (int)($_POST['year'] ?? 0);
    $color = post_string('color');
    $notes = post_string('notes');

    $make = $makeId > 0 ? fetch_one('SELECT id,name FROM vehicle_makes WHERE id=?', [$makeId]) : null;
    $isOtherMake = $make && strcasecmp($make['name'], 'Other') === 0;

    if (!$make) {
        $errors[] = 'Choose a vehicle make.';
    } elseif ($isOtherMake) {
        if ($customMake === '') $errors[] = 'Enter the vehicle brand.';
        if ($customModel === '') $errors[] = 'Enter the vehicle model.';
        $modelId = null;
    } elseif ($modelRaw === 'other') {
        if ($customModel === '') $errors[] = 'Enter the vehicle model.';
        $customMake = '';
        $modelId = null;
    } else {
        $customMake = '';
        $customModel = '';
        if (!$modelId || !fetch_one('SELECT id FROM vehicle_models WHERE id=? AND vehicle_make_id=?', [$modelId, $makeId])) {
            $errors[] = 'Choose a valid vehicle model or select Other.';
        }
    }

    if ($customMake !== '' && (strlen($customMake) > 80 || !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N} .&()'\\/-]{0,79}$/u", $customMake))) $errors[] = 'Enter a valid vehicle brand using 80 characters or fewer.';
    if ($customModel !== '' && (strlen($customModel) > 100 || !preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N} .&()'\\/-]{0,99}$/u", $customModel))) $errors[] = 'Enter a valid vehicle model using 100 characters or fewer.';
    if (!preg_match('/^[A-Z0-9 -]{2,20}$/', $plate)) $errors[] = 'Enter a valid plate number.';
    if ($message = validate_year_value($year)) $errors[] = $message;
    if (fetch_one('SELECT id FROM vehicles WHERE user_id=? AND plate_number=? AND id<>?', [$uid, $plate, $id])) $errors[] = 'This plate number is already saved.';

    if (!$errors) {
        query(
            'UPDATE vehicles SET vehicle_make_id=?,vehicle_model_id=?,custom_make=?,custom_model=?,plate_number=?,year=?,color=?,notes=? WHERE id=? AND user_id=?',
            [$makeId, $modelId, $customMake ?: null, $customModel ?: null, $plate, $year, $color ?: null, $notes ?: null, $id, $uid]
        );
        flash('success', 'Vehicle updated.');
        redirect('customer/vehicles.php');
    }
}

$selectedMakeId = (int)($_POST['make_id'] ?? $vehicle['vehicle_make_id']);
if (array_key_exists('model_id', $_POST)) {
    $selectedModel = post_string('model_id');
} else {
    $selectedModel = $vehicle['vehicle_model_id'] ? (string)$vehicle['vehicle_model_id'] : ($vehicle['custom_model'] ? 'other' : '');
}
$pageTitle = 'Edit Vehicle';
$pageScripts = ['vehicle-form.js'];
require APP_ROOT . '/includes/header.php';
?>
<div class="dashboard-shell">
<?php require APP_ROOT . '/includes/customer_sidebar.php'; ?>
<section class="dashboard-main">
  <div class="row justify-content-center"><div class="col-xl-9">
    <header class="page-header"><div class="page-header-copy"><nav aria-label="Breadcrumb"><ol class="breadcrumb mb-1"><li class="breadcrumb-item"><a href="<?= e(url('customer/dashboard.php')) ?>">Dashboard</a></li><li class="breadcrumb-item"><a href="<?= e(url('customer/vehicles.php')) ?>">Vehicles</a></li><li class="breadcrumb-item active" aria-current="page">Edit vehicle</li></ol></nav><h1 class="section-title mb-1">Edit vehicle</h1><p class="text-secondary mb-0">Update the saved details for <strong><?= e($vehicle['plate_number']) ?></strong>.</p></div><a class="btn btn-outline-dark rounded-pill" href="<?= e(url('customer/vehicles.php')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to vehicles</a></header>

    <?php if ($errors): ?><div class="alert alert-danger error-summary" role="alert" tabindex="-1"><strong>Changes were not saved</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <noscript><div class="alert alert-warning" role="alert">JavaScript is required to load vehicle models and show the manual Other fields.</div></noscript>

    <form method="post" class="form-card" novalidate data-submit-once>
      <?= csrf_field() ?>
      <div class="form-section">
        <h2 class="form-section-title">Vehicle identity</h2><p class="form-text mb-3">Select Other if the make or model is not included in the list.</p>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label" for="make_id">Make <?= required_mark() ?></label><select name="make_id" id="make_id" class="form-select" aria-describedby="makeHelp" required><?php foreach ($makes as $make): ?><option value="<?= (int)$make['id'] ?>" data-other="<?= strcasecmp($make['name'], 'Other') === 0 ? '1' : '0' ?>" <?= $selectedMakeId === (int)$make['id'] ? 'selected' : '' ?>><?= e($make['name']) ?></option><?php endforeach; ?></select><div class="form-text" id="makeHelp">Select Other to enter a custom brand.</div></div>
          <div class="col-md-6"><label class="form-label" for="model_id">Model <?= required_mark() ?></label><select name="model_id" id="model_id" class="form-select" data-selected-model="<?= e($selectedModel) ?>" aria-describedby="modelHelp" required><option value="">Loading models…</option></select><div class="form-text" id="modelHelp">Select Other to enter a custom model.</div></div>
          <div class="col-md-6 custom-vehicle-field" id="customMakeGroup" hidden><label class="form-label" for="custom_make">Enter vehicle brand <?= required_mark() ?></label><input name="custom_make" id="custom_make" class="form-control" maxlength="80" value="<?= e($_POST['custom_make'] ?? $vehicle['custom_make'] ?? '') ?>" disabled></div>
          <div class="col-md-6 custom-vehicle-field" id="customModelGroup" hidden><label class="form-label" for="custom_model">Enter vehicle model <?= required_mark() ?></label><input name="custom_model" id="custom_model" class="form-control" maxlength="100" value="<?= e($_POST['custom_model'] ?? $vehicle['custom_model'] ?? '') ?>" disabled></div>
        </div>
      </div>
      <div class="form-section">
        <h2 class="form-section-title">Registration details</h2>
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label" for="plate_number">Plate number <?= required_mark() ?></label><input name="plate_number" id="plate_number" class="form-control text-uppercase" maxlength="20" value="<?= e($_POST['plate_number'] ?? $vehicle['plate_number']) ?>" required></div>
          <div class="col-md-4"><label class="form-label" for="year">Year <?= required_mark() ?></label><input type="number" min="1980" max="<?= date('Y') + 1 ?>" name="year" id="year" class="form-control" value="<?= e($_POST['year'] ?? $vehicle['year']) ?>" required></div>
          <div class="col-md-4"><label class="form-label" for="color">Colour <span class="text-secondary fw-normal">(optional)</span></label><input name="color" id="color" class="form-control" maxlength="50" value="<?= e($_POST['color'] ?? $vehicle['color']) ?>"></div>
          <div class="col-12"><label class="form-label" for="notes">Notes <span class="text-secondary fw-normal">(optional)</span></label><textarea name="notes" id="notes" class="form-control" maxlength="255" rows="3"><?= e($_POST['notes'] ?? $vehicle['notes']) ?></textarea></div>
        </div>
      </div>
      <div class="form-actions"><button class="btn btn-brand rounded-pill px-4" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> Update vehicle</button><a class="btn btn-outline-dark rounded-pill" href="<?= e(url('customer/vehicles.php')) ?>">Cancel</a></div>
    </form>
  </div></div>
</section></div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
