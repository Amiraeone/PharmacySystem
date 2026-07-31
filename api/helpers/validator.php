<?php

declare(strict_types=1);


function getJsonInput(): ?array
{
    $rawData = file_get_contents('php://input');

    if ($rawData === false || trim($rawData) === '') {
        return null;
    }

    $data = json_decode($rawData, true);

    return is_array($data) ? $data : null;
}


function isRequired(array $data, string $field): bool
{
    if (!array_key_exists($field, $data)) {
        return false;
    }

    $value = $data[$field];

    if (is_string($value)) {
        return trim($value) !== '';
    }

    return $value !== null && $value !== '';
}


function sanitizeString(?string $value): string
{
    return trim((string) $value);
}


function sanitizeInt($value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        return null;
    }

    return (int) $value;
}


function sanitizeFloat($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }

    if (!is_numeric($value)) {
        return null;
    }

    return (float) $value;
}


function isValidDate(string $date, string $format = 'Y-m-d'): bool
{
    $parsed = DateTime::createFromFormat($format, $date);

    return $parsed !== false && $parsed->format($format) === $date;
}


function isNonEmptyArray($value): bool
{
    return is_array($value) && !empty($value);
}
