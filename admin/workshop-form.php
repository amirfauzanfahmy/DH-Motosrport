<?php
$record = $record ?? [];
$selectedServices = $selectedServices ?? [];
$selectedMakes = $selectedMakes ?? [];
$selectedModels = $selectedModels ?? [];
$selectedAmenities = $selectedAmenities ?? [];
$selectedPayments = $selectedPayments ?? [];

$posted = !empty($_POST);
$value = static fn(string $key, mixed $default = ''): mixed => $_POST[$key] ?? $record[$key] ?? $default;
$selectedIds = static fn(string $key, array $fallback): array => array_map('intval', $_POST[$key] ?? $fallback);
?>
<?php if (!empty($errors)): ?>
<div class="alert alert-danger error-summary" role="alert" tabindex="-1">
    <strong>Workshop could not be saved.</strong>
    <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-card" data-submit-once novalidate>
    <?= csrf_field() ?>

    <section class="form-section">
        <h2 class="form-section-title">Basic information</h2>
        <p class="form-text mb-3">Use accurate business details. Public pages may display this information to customers.</p>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="workshop_name">Workshop name <?= required_mark() ?></label>
                <input id="workshop_name" name="name" class="form-control" maxlength="180" required value="<?= e($value('name')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="workshop_status">Status <?= required_mark() ?></label>
                <select id="workshop_status" name="status" class="form-select" required>
                    <?php foreach (['Active', 'Inactive'] as $item): ?><option value="<?= e($item) ?>" <?= $value('status', 'Active') === $item ? 'selected' : '' ?>><?= e($item) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="4" maxlength="2000" placeholder="Describe the workshop, facilities and customer experience."><?= e($value('description')) ?></textarea>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="specialization">Specialization</label>
                <input id="specialization" name="specialization" class="form-control" maxlength="255" value="<?= e($value('specialization')) ?>" placeholder="e.g. European vehicles, air-conditioning and diagnostics">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="years_experience">Years of experience</label>
                <input id="years_experience" type="number" min="0" max="150" name="years_experience" class="form-control" value="<?= e($value('years_experience', 1)) ?>">
            </div>
        </div>
    </section>

    <section class="form-section">
        <h2 class="form-section-title">Location and contact</h2>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="address">Street address <?= required_mark() ?></label>
                <input id="address" name="address" class="form-control" maxlength="255" autocomplete="street-address" required value="<?= e($value('address')) ?>">
            </div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="neighborhood">Neighbourhood</label><input id="neighborhood" name="neighborhood" class="form-control" maxlength="100" value="<?= e($value('neighborhood')) ?>"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="city">City <?= required_mark() ?></label><input id="city" name="city" class="form-control" maxlength="100" required value="<?= e($value('city')) ?>"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="state">State</label><input id="state" name="state" class="form-control" maxlength="100" value="<?= e($value('state', 'Selangor')) ?>"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="postcode">Postcode</label><input id="postcode" name="postcode" class="form-control" inputmode="numeric" maxlength="10" value="<?= e($value('postcode')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="phone">Phone</label><input id="phone" type="tel" name="phone" class="form-control" autocomplete="tel" maxlength="30" value="<?= e($value('phone')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="whatsapp">WhatsApp</label><input id="whatsapp" type="tel" name="whatsapp" class="form-control" maxlength="30" value="<?= e($value('whatsapp')) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="email">Email</label><input id="email" type="email" name="email" class="form-control" autocomplete="email" maxlength="190" value="<?= e($value('email')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="latitude">Latitude</label><input id="latitude" type="number" step="0.0000001" min="-90" max="90" name="latitude" class="form-control" value="<?= e($value('latitude')) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="longitude">Longitude</label><input id="longitude" type="number" step="0.0000001" min="-180" max="180" name="longitude" class="form-control" value="<?= e($value('longitude')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="maps_url">Google Maps URL</label><input id="maps_url" type="url" name="maps_url" class="form-control" maxlength="1000" value="<?= e($value('maps_url')) ?>" placeholder="https://maps.google.com/..."><div class="form-text">Use an HTTP or HTTPS link to the correct listing.</div></div>
        </div>
    </section>

    <section class="form-section">
        <h2 class="form-section-title">Photo and service features</h2>
        <div class="row g-3 align-items-end">
            <div class="col-lg-7"><label class="form-label" for="image">Primary image</label><input id="image" type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG or WEBP, maximum 2 MB. Leave empty to keep the current image.</div></div>
            <div class="col-lg-5"><div class="check-grid">
                <?php foreach ([['warranty_available', 'warranty', 'Warranty available'], ['pickup_delivery', 'pickup', 'Pick-up and delivery'], ['courtesy_car', 'courtesy', 'Courtesy car']] as [$field, $id, $label]): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="<?= e($field) ?>" value="1" id="<?= e($id) ?>" <?= $posted ? (!empty($_POST[$field]) ? 'checked' : '') : (!empty($record[$field]) ? 'checked' : '') ?>><label class="form-check-label" for="<?= e($id) ?>"><?= e($label) ?></label></div>
                <?php endforeach; ?>
            </div></div>
        </div>
    </section>

    <section class="form-section">
        <h2 class="form-section-title">Vehicle compatibility</h2>
        <p class="form-text mb-3">Select general makes, then optionally select exact models. Selecting a model automatically records its make when saved.</p>
        <fieldset class="mb-4"><legend class="h6 fw-bold">Supported vehicle makes</legend><div class="option-grid">
            <?php $makeSelections = $selectedIds('make_ids', $selectedMakes); foreach ($allMakes as $make): $id = 'make_' . (int)$make['id']; ?>
            <div class="form-check option-check"><input class="form-check-input" id="<?= e($id) ?>" type="checkbox" name="make_ids[]" value="<?= (int)$make['id'] ?>" <?= in_array((int)$make['id'], $makeSelections, true) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($id) ?>"><?= e($make['name']) ?></label></div>
            <?php endforeach; ?>
        </div></fieldset>
        <fieldset><legend class="h6 fw-bold">Supported vehicle models <span class="text-secondary fw-normal small">(optional)</span></legend><div class="option-grid option-grid-wide">
            <?php $modelSelections = $selectedIds('model_ids', $selectedModels); foreach (($allModels ?? []) as $model): $id = 'model_' . (int)$model['id']; ?>
            <div class="form-check option-check"><input class="form-check-input" id="<?= e($id) ?>" type="checkbox" name="model_ids[]" value="<?= (int)$model['id'] ?>" <?= in_array((int)$model['id'], $modelSelections, true) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($id) ?>"><?= e($model['make_name'] . ' ' . $model['name']) ?></label></div>
            <?php endforeach; ?>
        </div></fieldset>
    </section>

    <section class="form-section">
        <h2 class="form-section-title">Amenities and payment methods</h2>
        <div class="row g-4">
            <fieldset class="col-lg-7"><legend class="h6 fw-bold">Amenities</legend><div class="option-grid option-grid-wide">
                <?php $amenitySelections = $selectedIds('amenity_ids', $selectedAmenities); foreach ($allAmenities as $amenity): $id = 'amenity_' . (int)$amenity['id']; ?>
                <div class="form-check option-check"><input class="form-check-input" id="<?= e($id) ?>" type="checkbox" name="amenity_ids[]" value="<?= (int)$amenity['id'] ?>" <?= in_array((int)$amenity['id'], $amenitySelections, true) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($id) ?>"><?= e($amenity['name']) ?></label></div>
                <?php endforeach; ?>
            </div></fieldset>
            <fieldset class="col-lg-5"><legend class="h6 fw-bold">Payment methods</legend><div class="option-grid">
                <?php $paymentSelections = $selectedIds('payment_method_ids', $selectedPayments); foreach ($allPaymentMethods as $method): $id = 'payment_' . (int)$method['id']; ?>
                <div class="form-check option-check"><input class="form-check-input" id="<?= e($id) ?>" type="checkbox" name="payment_method_ids[]" value="<?= (int)$method['id'] ?>" <?= in_array((int)$method['id'], $paymentSelections, true) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($id) ?>"><?= e($method['name']) ?></label></div>
                <?php endforeach; ?>
            </div></fieldset>
        </div>
    </section>

    <section class="form-section">
        <h2 class="form-section-title">Services and estimates</h2>
        <p class="form-text mb-3">Enable only services this workshop actually offers. Prices are workshop-managed estimates, not Google data.</p>
        <div class="table-responsive"><table class="table align-middle service-config-table"><caption class="visually-hidden">Configure workshop services and estimated pricing</caption><thead><tr><th scope="col">Offer</th><th scope="col">Service</th><th scope="col">Minimum RM</th><th scope="col">Maximum RM</th><th scope="col">Minutes</th><th scope="col">Same day</th><th scope="col">Warranty months</th></tr></thead><tbody>
        <?php foreach ($allServices as $service):
            $serviceId = (int)$service['id'];
            $existing = $selectedServices[$serviceId] ?? [];
            $postedServices = array_map('intval', $_POST['service_ids'] ?? []);
            $checked = isset($selectedServices[$serviceId]) || in_array($serviceId, $postedServices, true);
        ?>
        <tr>
            <td><div class="form-check"><input class="form-check-input" id="service_<?= $serviceId ?>" type="checkbox" name="service_ids[]" value="<?= $serviceId ?>" <?= $checked ? 'checked' : '' ?>><label class="visually-hidden" for="service_<?= $serviceId ?>">Offer <?= e($service['name']) ?></label></div></td>
            <th scope="row"><label for="service_<?= $serviceId ?>"><?= e($service['name']) ?></label></th>
            <td><label class="visually-hidden" for="min_<?= $serviceId ?>">Minimum price for <?= e($service['name']) ?></label><input id="min_<?= $serviceId ?>" type="number" step="0.01" min="0" class="form-control" name="service_price_min[<?= $serviceId ?>]" value="<?= e($_POST['service_price_min'][$serviceId] ?? $existing['price_min'] ?? '') ?>"></td>
            <td><label class="visually-hidden" for="max_<?= $serviceId ?>">Maximum price for <?= e($service['name']) ?></label><input id="max_<?= $serviceId ?>" type="number" step="0.01" min="0" class="form-control" name="service_price_max[<?= $serviceId ?>]" value="<?= e($_POST['service_price_max'][$serviceId] ?? $existing['price_max'] ?? '') ?>"></td>
            <td><label class="visually-hidden" for="duration_<?= $serviceId ?>">Duration minutes for <?= e($service['name']) ?></label><input id="duration_<?= $serviceId ?>" type="number" min="15" max="1440" class="form-control" name="service_duration[<?= $serviceId ?>]" value="<?= e($_POST['service_duration'][$serviceId] ?? $existing['duration_minutes'] ?? $service['default_duration_minutes']) ?>"></td>
            <td class="text-center"><input type="checkbox" class="form-check-input" name="service_same_day[<?= $serviceId ?>]" value="1" aria-label="Same-day service for <?= e($service['name']) ?>" <?= $posted ? (!empty($_POST['service_same_day'][$serviceId]) ? 'checked' : '') : (!empty($existing['same_day']) ? 'checked' : '') ?>></td>
            <td><label class="visually-hidden" for="warranty_<?= $serviceId ?>">Warranty months for <?= e($service['name']) ?></label><input id="warranty_<?= $serviceId ?>" type="number" min="0" max="120" class="form-control" name="service_warranty[<?= $serviceId ?>]" value="<?= e($_POST['service_warranty'][$serviceId] ?? $existing['warranty_months'] ?? 0) ?>"></td>
        </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>

    <div class="form-actions"><button class="btn btn-brand rounded-pill px-4" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Save workshop</button><a href="<?= e(url('admin/workshops.php')) ?>" class="btn btn-outline-secondary rounded-pill">Cancel</a></div>
</form>
