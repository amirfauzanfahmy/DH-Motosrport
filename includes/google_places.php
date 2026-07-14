<?php

function google_places_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require APP_ROOT . '/config/google_places.php';
    }
    return $key === null ? $config : ($config[$key] ?? $default);
}

function google_places_enabled(): bool
{
    $key = trim((string)google_places_config('api_key', ''));
    return $key !== '' && $key !== 'PASTE_YOUR_GOOGLE_PLACES_API_KEY_HERE';
}

function google_places_http_json(string $url, string $method = 'GET', ?array $body = null, array $headers = []): array
{
    $timeout = max(3, (int)google_places_config('request_timeout_seconds', 12));
    $headers[] = 'Accept: application/json';
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'DH-Motorsport-Workshop-Finder/1.0',
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $error !== '') {
            return ['ok' => false, 'status' => $status, 'error' => 'Google Places connection failed.', 'details' => $error];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'timeout' => $timeout,
                'ignore_errors' => true,
                'header' => implode("\r\n", $headers),
                'content' => $body !== null ? json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $match)) {
                $status = (int)$match[1];
                break;
            }
        }
        if ($raw === false) {
            return ['ok' => false, 'status' => $status, 'error' => 'Google Places connection failed.'];
        }
    }

    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'status' => $status, 'error' => 'Google Places returned an unreadable response.'];
    }
    if ($status < 200 || $status >= 300) {
        $message = (string)($decoded['error']['message'] ?? 'Google Places request failed.');
        return ['ok' => false, 'status' => $status, 'error' => $message, 'response' => $decoded];
    }
    return ['ok' => true, 'status' => $status, 'data' => $decoded];
}

function google_places_public_error(array $response): string
{
    $status = (int)($response['status'] ?? 0);
    return match (true) {
        $status === 400 => 'The live workshop search could not understand this request. Check the location and try again.',
        in_array($status, [401, 403], true) => 'Live workshop search is not authorised. Check the Google Places API configuration.',
        $status === 429 => 'The live search limit has been reached temporarily. Please wait a moment and try again.',
        $status >= 500 => 'Google workshop information is temporarily unavailable. Please try again shortly.',
        default => 'The live workshop service could not be reached. Check your connection and try again.',
    };
}

function google_places_service_type(string $serviceName): string
{
    $name = strtolower($serviceName);
    if (str_contains($name, 'tyre') || str_contains($name, 'tire') || str_contains($name, 'wheel alignment')) {
        return 'tire_shop';
    }
    return 'car_repair';
}

function google_places_search(array $filters): array
{
    if (!google_places_enabled()) {
        return [
            'enabled' => false,
            'places' => [],
            'next_page_token' => null,
            'error' => 'Google Places API is not configured yet.',
        ];
    }

    $location = trim((string)($filters['location'] ?? ''));
    $serviceName = trim((string)($filters['service_name'] ?? 'Car repair'));
    $lat = is_numeric($filters['lat'] ?? null) ? (float)$filters['lat'] : null;
    $lng = is_numeric($filters['lng'] ?? null) ? (float)$filters['lng'] : null;
    $pageToken = trim((string)($filters['page_token'] ?? ''));

    if ($location === '' && ($lat === null || $lng === null)) {
        return ['enabled' => true, 'places' => [], 'next_page_token' => null, 'error' => 'Choose a Malaysian location first.'];
    }

    $isCurrentLocation = strcasecmp($location, 'Current location') === 0;
    $textQuery = $isCurrentLocation
        ? $serviceName . ' car repair workshop near me'
        : $serviceName . ' car repair workshop in ' . $location . ', Malaysia';

    $body = [
        'textQuery' => $textQuery,
        'includedType' => google_places_service_type($serviceName),
        'strictTypeFiltering' => false,
        'languageCode' => (string)google_places_config('language_code', 'en'),
        'regionCode' => (string)google_places_config('country_code', 'MY'),
        'pageSize' => max(1, min(20, (int)google_places_config('page_size', 20))),
    ];
    if ($pageToken !== '') {
        $body['pageToken'] = $pageToken;
    }
    if ($lat !== null && $lng !== null) {
        $body['locationBias'] = [
            'circle' => [
                'center' => ['latitude' => $lat, 'longitude' => $lng],
                'radius' => 50000.0,
            ],
        ];
    }

    $fieldMask = implode(',', [
        'places.id',
        'places.displayName',
        'places.formattedAddress',
        'places.location',
        'places.rating',
        'places.userRatingCount',
        'places.googleMapsUri',
        'places.businessStatus',
        'places.primaryTypeDisplayName',
        'places.currentOpeningHours.openNow',
        'places.attributions',
        'nextPageToken',
    ]);

    $response = google_places_http_json(
        'https://places.googleapis.com/v1/places:searchText',
        'POST',
        $body,
        [
            'X-Goog-Api-Key: ' . google_places_config('api_key'),
            'X-Goog-FieldMask: ' . $fieldMask,
        ]
    );

    if (!$response['ok']) {
        error_log('Google Places search error: ' . ($response['error'] ?? 'Unknown error'));
        return [
            'enabled' => true,
            'places' => [],
            'next_page_token' => null,
            'error' => google_places_public_error($response),
        ];
    }

    $places = [];
    foreach (($response['data']['places'] ?? []) as $place) {
        if (!is_array($place) || empty($place['id'])) continue;
        // Show only listings Google currently identifies as operational.
        if (($place['businessStatus'] ?? '') !== 'OPERATIONAL') continue;
        $places[] = google_place_to_result($place, $filters);
    }
    $places = google_places_sort($places, (string)($filters['priority'] ?? 'best_match'), (string)($filters['sort'] ?? 'recommended'));

    return [
        'enabled' => true,
        'places' => $places,
        'next_page_token' => $response['data']['nextPageToken'] ?? null,
        'error' => null,
    ];
}

function google_place_details(string $placeId): ?array
{
    static $requestCache = [];
    $placeId = trim($placeId);
    if (!google_places_enabled() || $placeId === '' || !preg_match('/^[A-Za-z0-9_-]{8,255}$/', $placeId)) {
        return null;
    }
    if (array_key_exists($placeId, $requestCache)) {
        return $requestCache[$placeId];
    }
    $fieldMask = implode(',', [
        'id', 'displayName', 'formattedAddress', 'location', 'rating', 'userRatingCount',
        'googleMapsUri', 'businessStatus', 'primaryTypeDisplayName', 'nationalPhoneNumber',
        'internationalPhoneNumber', 'websiteUri', 'currentOpeningHours', 'regularOpeningHours', 'attributions',
    ]);
    $response = google_places_http_json(
        'https://places.googleapis.com/v1/places/' . rawurlencode($placeId),
        'GET',
        null,
        [
            'X-Goog-Api-Key: ' . google_places_config('api_key'),
            'X-Goog-FieldMask: ' . $fieldMask,
        ]
    );
    if (!$response['ok']) {
        error_log('Google Places details error: ' . ($response['error'] ?? 'Unknown error'));
        $requestCache[$placeId] = null;
        return null;
    }
    $requestCache[$placeId] = google_place_to_result($response['data'], []);
    if (($requestCache[$placeId]['business_status'] ?? '') !== 'OPERATIONAL') {
        $requestCache[$placeId] = null;
    }
    return $requestCache[$placeId];
}

function google_place_to_result(array $place, array $filters = []): array
{
    $lat = is_numeric($filters['lat'] ?? null) ? (float)$filters['lat'] : null;
    $lng = is_numeric($filters['lng'] ?? null) ? (float)$filters['lng'] : null;
    $placeLat = isset($place['location']['latitude']) ? (float)$place['location']['latitude'] : null;
    $placeLng = isset($place['location']['longitude']) ? (float)$place['location']['longitude'] : null;
    $distance = null;
    if ($lat !== null && $lng !== null && $placeLat !== null && $placeLng !== null) {
        $distance = round(haversine_km($lat, $lng, $placeLat, $placeLng), 1);
    }

    $rating = isset($place['rating']) ? (float)$place['rating'] : 0.0;
    $reviewCount = isset($place['userRatingCount']) ? (int)$place['userRatingCount'] : 0;
    $openNow = (bool)($place['currentOpeningHours']['openNow'] ?? false);
    $businessStatus = (string)($place['businessStatus'] ?? 'BUSINESS_STATUS_UNSPECIFIED');
    $matchScore = google_place_match_score($rating, $reviewCount, $openNow, $businessStatus, $distance, (string)($filters['priority'] ?? 'best_match'));

    return [
        'source' => 'google',
        'place_id' => (string)$place['id'],
        'name' => (string)($place['displayName']['text'] ?? 'Workshop'),
        'address' => (string)($place['formattedAddress'] ?? ''),
        'latitude' => $placeLat,
        'longitude' => $placeLng,
        'average_rating' => $rating,
        'review_count' => $reviewCount,
        'maps_url' => (string)($place['googleMapsUri'] ?? ''),
        'website_url' => (string)($place['websiteUri'] ?? ''),
        'phone' => (string)($place['nationalPhoneNumber'] ?? $place['internationalPhoneNumber'] ?? ''),
        'primary_type' => (string)($place['primaryTypeDisplayName']['text'] ?? 'Automotive service'),
        'is_open_now' => $openNow,
        'business_status' => $businessStatus,
        'distance_km' => $distance,
        'match_score' => $matchScore,
        'match_label' => match (true) {
            $matchScore >= 90 => 'Excellent Match',
            $matchScore >= 80 => 'Strong Match',
            $matchScore >= 65 => 'Good Match',
            default => 'Possible Match',
        },
        'opening_hours' => $place['regularOpeningHours']['weekdayDescriptions'] ?? [],
        'attributions' => $place['attributions'] ?? [],
    ];
}

function google_place_match_score(float $rating, int $reviews, bool $openNow, string $businessStatus, ?float $distance, string $priority): int
{
    $ratingComponent = min(1, $rating / 5);
    $reviewComponent = min(1, log10(max(1, $reviews)) / 3);
    $distanceComponent = $distance === null ? 0.6 : match (true) {
        $distance <= 5 => 1.0,
        $distance <= 10 => 0.85,
        $distance <= 20 => 0.65,
        $distance <= 40 => 0.4,
        default => 0.2,
    };
    $operational = $businessStatus === 'OPERATIONAL' ? 1.0 : 0.35;
    $open = $openNow ? 1.0 : 0.45;

    $score = match ($priority) {
        'highest_rating' => ($ratingComponent * 55) + ($reviewComponent * 25) + ($operational * 10) + ($open * 10),
        'closest' => ($distanceComponent * 50) + ($ratingComponent * 25) + ($reviewComponent * 10) + ($operational * 10) + ($open * 5),
        'earliest' => ($open * 40) + ($ratingComponent * 30) + ($reviewComponent * 15) + ($operational * 15),
        'specialized' => ($ratingComponent * 35) + ($reviewComponent * 25) + ($operational * 20) + ($open * 10) + ($distanceComponent * 10),
        'lowest_price' => ($ratingComponent * 35) + ($reviewComponent * 25) + ($operational * 20) + ($distanceComponent * 15) + ($open * 5),
        default => ($ratingComponent * 35) + ($reviewComponent * 25) + ($distanceComponent * 20) + ($operational * 10) + ($open * 10),
    };
    return max(0, min(100, (int)round($score)));
}

function google_places_sort(array $places, string $priority, string $sort): array
{
    usort($places, function (array $a, array $b) use ($priority, $sort): int {
        $mode = $sort !== '' && $sort !== 'recommended' ? $sort : $priority;
        return match ($mode) {
            'highest_rating' => [$b['average_rating'], $b['review_count']] <=> [$a['average_rating'], $a['review_count']],
            'most_reviewed' => $b['review_count'] <=> $a['review_count'],
            'closest' => ($a['distance_km'] ?? PHP_FLOAT_MAX) <=> ($b['distance_km'] ?? PHP_FLOAT_MAX),
            'earliest' => [(int)$b['is_open_now'], $b['match_score']] <=> [(int)$a['is_open_now'], $a['match_score']],
            default => $b['match_score'] <=> $a['match_score'],
        };
    });
    return $places;
}

function google_maps_fallback_url(string $placeId): string
{
    return 'https://www.google.com/maps/search/?api=1&query=car+repair&query_place_id=' . rawurlencode($placeId);
}

function google_attribution_html(array $attributions = []): string
{
    $html = '<span class="google-maps-attribution" translate="no">Google Maps</span>';
    foreach ($attributions as $attribution) {
        if (!is_array($attribution)) continue;
        $provider = trim((string)($attribution['provider'] ?? ''));
        $uri = trim((string)($attribution['providerUri'] ?? ''));
        if ($provider === '') continue;
        $html .= ' · ';
        if ($uri !== '' && filter_var($uri, FILTER_VALIDATE_URL)) {
            $html .= '<a href="' . e($uri) . '" target="_blank" rel="noopener">' . e($provider) . '</a>';
        } else {
            $html .= e($provider);
        }
    }
    return $html;
}
