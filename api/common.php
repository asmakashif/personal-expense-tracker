<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

final class ApiException extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        $this->status = $status;
        parent::__construct($message);
    }
}

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api(callable $handler): void
{
    try {
        $handler();
    } catch (ApiException $error) {
        respond(['error' => $error->getMessage()], $error->status);
    } catch (PDOException $error) {
        error_log('Expense tracker database error: ' . $error->getMessage());
        respond(['error' => 'The database is unavailable. Check the local database setup and try again.'], 503);
    } catch (Throwable $error) {
        error_log('Expense tracker API error: ' . $error->getMessage());
        respond(['error' => 'An unexpected server error occurred.'], 500);
    }
}

function require_method(string ...$methods): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        throw new ApiException(405, 'Method not allowed.');
    }
}

function request_data(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($data)) {
        throw new ApiException(400, 'Request body must be valid JSON.');
    }
    return $data;
}

function require_csrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($expected) || !is_string($provided) || $expected === '' || !hash_equals($expected, $provided)) {
        throw new ApiException(403, 'Your session token is missing or expired. Refresh the page and try again.');
    }
}

function require_user(): int
{
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) || $id < 1) {
        throw new ApiException(401, 'Please sign in to continue.');
    }
    return $id;
}

function positive_id(mixed $value, string $label = 'ID'): int
{
    if (!is_string($value) && !is_int($value)) {
        throw new ApiException(400, "{$label} must be a positive integer.");
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($parsed === false) {
        throw new ApiException(400, "{$label} must be a positive integer.");
    }
    return $parsed;
}

function valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
}

function validated_amount(mixed $value): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        throw new ApiException(422, 'Enter a valid amount greater than zero.');
    }
    $amount = trim((string)$value);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount) || (float)$amount <= 0) {
        throw new ApiException(422, 'Enter a valid amount greater than zero with up to two decimal places.');
    }
    return number_format((float)$amount, 2, '.', '');
}

function validated_text(mixed $value, string $label, int $maxLength, bool $required = true): string
{
    if (!is_string($value)) {
        throw new ApiException(422, "{$label} must be text.");
    }
    $text = trim($value);
    if (($required && $text === '') || mb_strlen($text, 'UTF-8') > $maxLength) {
        throw new ApiException(422, "{$label} is required and must be no more than {$maxLength} characters.");
    }
    return $text;
}

function validated_choice(mixed $value, string $label, array $choices): string
{
    if (!is_string($value) || !in_array($value, $choices, true)) {
        throw new ApiException(422, "Choose a valid {$label}.");
    }
    return $value;
}

function validated_period(mixed $value, string $label = 'Month'): array
{
    if (!is_string($value) || !preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $matches)) {
        throw new ApiException(422, "{$label} must use YYYY-MM format.");
    }
    $year = (int)$matches[1];
    if ($year < 2000 || $year > 2200) {
        throw new ApiException(422, "{$label} year must be between 2000 and 2200.");
    }
    return [$year, (int)$matches[2]];
}

function rotate_csrf_token(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
