<?php
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earth = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function search_workshops(array $filters): array
{
    $location = trim((string)($filters['location'] ?? ''));
    $makeId = (int)($filters['make_id'] ?? 0);
    $modelId = (int)($filters['model_id'] ?? 0);
    $serviceId = (int)($filters['service_id'] ?? 0);
    $lat = is_numeric($filters['lat'] ?? null) ? (float)$filters['lat'] : null;
    $lng = is_numeric($filters['lng'] ?? null) ? (float)$filters['lng'] : null;
    $todayName = date('l');

    $params = [':today_name' => $todayName];
    $where = ["w.status = 'Active'"];
    if ($location !== '') {
        // Native MySQL prepared statements cannot reuse the same named
        // placeholder more than once, so each LIKE condition has its own name.
        $locationPattern = '%' . $location . '%';
        $where[] = '(w.name LIKE :location_name
            OR w.neighborhood LIKE :location_neighborhood
            OR w.city LIKE :location_city
            OR w.state LIKE :location_state
            OR w.postcode LIKE :location_postcode)';
        $params[':location_name'] = $locationPattern;
        $params[':location_neighborhood'] = $locationPattern;
        $params[':location_city'] = $locationPattern;
        $params[':location_state'] = $locationPattern;
        $params[':location_postcode'] = $locationPattern;
    }
    if ($makeId > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_vehicle_makes wvmx WHERE wvmx.workshop_id = w.id AND wvmx.vehicle_make_id = :make_id)';
        $params[':make_id'] = $makeId;
    }
    if ($modelId > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_vehicle_models wvmdx WHERE wvmdx.workshop_id = w.id AND wvmdx.vehicle_model_id = :model_id)';
        $params[':model_id'] = $modelId;
    }
    if ($serviceId > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_services wsx WHERE wsx.workshop_id = w.id AND wsx.service_id = :service_id AND wsx.status = \'Active\')';
        $params[':service_id'] = $serviceId;
    }
    if (!empty($filters['open_now'])) {
        $where[] = '(woh.is_closed = 0 AND CURTIME() BETWEEN woh.open_time AND woh.close_time)';
    }
    if (!empty($filters['weekend'])) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_opening_hours wowe WHERE wowe.workshop_id = w.id AND wowe.day_of_week IN (\'Saturday\',\'Sunday\') AND wowe.is_closed = 0)';
    }
    if (!empty($filters['same_day'])) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_services wsday WHERE wsday.workshop_id = w.id AND wsday.same_day = 1)';
    }
    if (!empty($filters['warranty'])) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_services wsw WHERE wsw.workshop_id = w.id AND wsw.warranty_months > 0)';
    }
    if ((int)($filters['amenity_id'] ?? 0) > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_amenities wax WHERE wax.workshop_id = w.id AND wax.amenity_id = :amenity_id)';
        $params[':amenity_id'] = (int)$filters['amenity_id'];
    }
    if ((int)($filters['payment_method_id'] ?? 0) > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM workshop_payment_methods wpmx WHERE wpmx.workshop_id = w.id AND wpmx.payment_method_id = :payment_method_id)';
        $params[':payment_method_id'] = (int)$filters['payment_method_id'];
    }

    $sql = "SELECT
        w.*,
        COALESCE(rv.average_rating, 0) AS average_rating,
        COALESCE(rv.review_count, 0) AS review_count,
        COALESCE(sp.price_min, 0) AS relevant_price_min,
        COALESCE(sp.price_max, 0) AS relevant_price_max,
        COALESCE(sp.same_day, 0) AS same_day,
        COALESCE(sp.warranty_months, 0) AS warranty_months,
        sp.service_name AS relevant_service,
        brands.brand_names,
        amenities.amenity_names,
        paymethods.payment_method_names,
        av.earliest_date,
        woh.open_time,
        woh.close_time,
        woh.is_closed,
        CASE WHEN woh.is_closed = 0 AND CURTIME() BETWEEN woh.open_time AND woh.close_time THEN 1 ELSE 0 END AS is_open_now,
        COALESCE(img.image_path, 'assets/images/workshop-default.svg') AS primary_image
    FROM workshops w
    LEFT JOIN (
        SELECT workshop_id, ROUND(AVG(rating), 1) average_rating, COUNT(*) review_count
        FROM reviews WHERE status = 'Approved' GROUP BY workshop_id
    ) rv ON rv.workshop_id = w.id
    LEFT JOIN (
        SELECT ws.workshop_id,
               MIN(ws.price_min) price_min,
               MAX(ws.price_max) price_max,
               MAX(ws.same_day) same_day,
               MAX(ws.warranty_months) warranty_months,
               GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') service_name
        FROM workshop_services ws
        JOIN services s ON s.id = ws.service_id
        WHERE ws.status = 'Active'" . ($serviceId > 0 ? " AND ws.service_id = :service_id_aggregate" : '') . "
        GROUP BY ws.workshop_id
    ) sp ON sp.workshop_id = w.id
    LEFT JOIN (
        SELECT wvm.workshop_id, GROUP_CONCAT(DISTINCT vm.name ORDER BY vm.name SEPARATOR ', ') brand_names
        FROM workshop_vehicle_makes wvm JOIN vehicle_makes vm ON vm.id = wvm.vehicle_make_id GROUP BY wvm.workshop_id
    ) brands ON brands.workshop_id = w.id
    LEFT JOIN (
        SELECT wa.workshop_id, GROUP_CONCAT(DISTINCT a.name ORDER BY a.name SEPARATOR ', ') amenity_names
        FROM workshop_amenities wa JOIN amenities a ON a.id = wa.amenity_id GROUP BY wa.workshop_id
    ) amenities ON amenities.workshop_id = w.id
    LEFT JOIN (
        SELECT wpm.workshop_id, GROUP_CONCAT(DISTINCT pm.name ORDER BY pm.name SEPARATOR ', ') payment_method_names
        FROM workshop_payment_methods wpm JOIN payment_methods pm ON pm.id = wpm.payment_method_id GROUP BY wpm.workshop_id
    ) paymethods ON paymethods.workshop_id = w.id
    LEFT JOIN (
        SELECT workshop_id, MIN(slot_date) earliest_date FROM workshop_availability
        WHERE status = 'Available' AND slot_date >= CURDATE() GROUP BY workshop_id
    ) av ON av.workshop_id = w.id
    LEFT JOIN workshop_opening_hours woh ON woh.workshop_id = w.id AND woh.day_of_week = :today_name
    LEFT JOIN workshop_images img ON img.workshop_id = w.id AND img.is_primary = 1
    WHERE " . implode(' AND ', $where) . "
    LIMIT 150";

    if ($serviceId > 0) $params[':service_id_aggregate'] = $serviceId;
    $rows = fetch_all($sql, $params);

    $prices = array_values(array_filter(array_map(fn($r) => (float)$r['relevant_price_min'], $rows), fn($p) => $p > 0));
    $minPrice = $prices ? min($prices) : 0;
    $maxPrice = $prices ? max($prices) : 1;
    $priority = (string)($filters['priority'] ?? 'best_match');

    foreach ($rows as &$row) {
        $row['distance_km'] = null;
        if ($lat !== null && $lng !== null && $row['latitude'] !== null && $row['longitude'] !== null) {
            $row['distance_km'] = round(haversine_km($lat, $lng, (float)$row['latitude'], (float)$row['longitude']), 1);
        }
        $row['match_score'] = calculate_match_score($row, $filters, $minPrice, $maxPrice, $priority);
        $row['match_label'] = match (true) {
            $row['match_score'] >= 90 => 'Excellent Match',
            $row['match_score'] >= 80 => 'Strong Match',
            $row['match_score'] >= 65 => 'Good Match',
            default => 'Possible Match',
        };
    }
    unset($row);

    $rows = array_values(array_filter($rows, function ($row) use ($filters) {
        if ((float)($filters['min_rating'] ?? 0) > (float)$row['average_rating']) return false;
        if ((float)($filters['price_max'] ?? 0) > 0 && (float)$row['relevant_price_min'] > (float)$filters['price_max']) return false;
        if ((float)($filters['max_distance'] ?? 0) > 0 && $row['distance_km'] !== null && $row['distance_km'] > (float)$filters['max_distance']) return false;
        return true;
    }));

    $sort = (string)($filters['sort'] ?? 'recommended');
    usort($rows, function ($a, $b) use ($sort) {
        return match ($sort) {
            'highest_rated' => [$b['average_rating'], $b['review_count']] <=> [$a['average_rating'], $a['review_count']],
            'most_reviewed' => $b['review_count'] <=> $a['review_count'],
            'lowest_price' => $a['relevant_price_min'] <=> $b['relevant_price_min'],
            'highest_price' => $b['relevant_price_min'] <=> $a['relevant_price_min'],
            'nearest' => ($a['distance_km'] ?? PHP_FLOAT_MAX) <=> ($b['distance_km'] ?? PHP_FLOAT_MAX),
            'earliest' => ($a['earliest_date'] ?? '9999-12-31') <=> ($b['earliest_date'] ?? '9999-12-31'),
            default => $b['match_score'] <=> $a['match_score'],
        };
    });
    return $rows;
}

function calculate_match_score(array $row, array $filters, float $minPrice, float $maxPrice, string $priority): int
{
    $weights = match ($priority) {
        'lowest_price' => ['service'=>30,'brand'=>15,'location'=>15,'rating'=>10,'price'=>25,'availability'=>5],
        'highest_rating' => ['service'=>30,'brand'=>15,'location'=>15,'rating'=>30,'price'=>5,'availability'=>5],
        'closest' => ['service'=>25,'brand'=>15,'location'=>35,'rating'=>10,'price'=>10,'availability'=>5],
        'specialized' => ['service'=>35,'brand'=>30,'location'=>15,'rating'=>10,'price'=>5,'availability'=>5],
        'earliest' => ['service'=>30,'brand'=>15,'location'=>15,'rating'=>10,'price'=>5,'availability'=>25],
        default => ['service'=>30,'brand'=>20,'location'=>20,'rating'=>15,'price'=>10,'availability'=>5],
    };

    $serviceScore = !empty($filters['service_id']) ? (!empty($row['relevant_service']) ? 1 : 0) : .8;
    $brandScore = !empty($filters['make_id']) ? (!empty($row['brand_names']) ? 1 : 0) : .7;
    $distance = $row['distance_km'];
    if ($distance !== null) {
        $locationScore = match (true) { $distance <= 5 => 1, $distance <= 10 => .85, $distance <= 20 => .65, $distance <= 40 => .4, default => .2 };
    } else {
        $locationScore = !empty($filters['location']) ? 1 : .65;
    }
    $ratingScore = min(1, ((float)$row['average_rating'] / 5) * .8 + min(1, (int)$row['review_count'] / 25) * .2);
    $price = (float)$row['relevant_price_min'];
    $priceScore = $price > 0 ? 1 - (($price - $minPrice) / max(1, $maxPrice - $minPrice)) : .4;
    $availabilityScore = .3;
    if (!empty($row['earliest_date'])) {
        $days = (int)floor((strtotime($row['earliest_date']) - strtotime(date('Y-m-d'))) / 86400);
        $availabilityScore = match (true) { $days <= 2 => 1, $days <= 7 => .8, $days <= 14 => .55, default => .35 };
    }

    $score = $serviceScore * $weights['service'] + $brandScore * $weights['brand'] + $locationScore * $weights['location']
        + $ratingScore * $weights['rating'] + $priceScore * $weights['price'] + $availabilityScore * $weights['availability'];
    return max(0, min(100, (int)round($score)));
}
