<?php
/**
 * Public form submissions (contact, order request, newsletter).
 */
defined('APP_ROOT') || exit;

/** True when the hidden honeypot field was filled in (bots). */
function is_spam_submission(): bool
{
    return input($_POST, 'website') !== '';
}

/** Allow one public submission per 30 seconds per session. */
function submission_throttled(): bool
{
    $last = $_SESSION['last_submission_at'] ?? 0;
    return time() - (int) $last < 30;
}

function store_submission(string $type, array $data): void
{
    $cols = ['type' => $type, 'ip_address' => client_ip()] + $data;
    $names = array_keys($cols);
    $sql = 'INSERT INTO submissions (' . implode(', ', $names) . ') VALUES (:' . implode(', :', $names) . ')';
    db_query($sql, $cols);
    $_SESSION['last_submission_at'] = time();
}

/**
 * Validate common fields. $rules: field => [label, required(bool), maxLength].
 * Returns [clean values, errors].
 */
function validate_fields(array $rules): array
{
    $values = [];
    $errors = [];
    foreach ($rules as $field => [$label, $required, $max]) {
        $v = input($_POST, $field);
        if ($required && $v === '') {
            $errors[$field] = "$label is required.";
        } elseif (mb_strlen($v) > $max) {
            $errors[$field] = "$label must be at most $max characters.";
        }
        $values[$field] = $v;
    }
    if (isset($values['email']) && $values['email'] !== '' && !isset($errors['email'])
        && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    return [$values, $errors];
}

/** Render a field error message (and aria attributes helper). */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="err-' . e($field) . '">' . e($errors[$field]) . '</p>' : '';
}

function field_aria(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
}
