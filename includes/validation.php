<?php
function validate_required(array $data, array $fields): array
{
    $errors = [];
    foreach ($fields as $field => $label) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
            $errors[$field] = $label . ' is required.';
        }
    }
    return $errors;
}

function validate_email_value(string $email): ?string
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
}

function validate_date_value(string $date, bool $futureOnly = false): ?string
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) return 'Enter a valid date.';
    if ($futureOnly && $date < date('Y-m-d')) return 'Choose today or a future date.';
    return null;
}

function validate_year_value(int $year): ?string
{
    $max = (int)date('Y') + 1;
    return ($year >= 1980 && $year <= $max) ? null : "Year must be between 1980 and {$max}.";
}
