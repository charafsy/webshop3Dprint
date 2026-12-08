<?php
/** Hulpfuncties voor verzoeken, doorsturen, meldingen en CSRF-beveiliging. */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Huidig pad zonder basispad, bijv. "product/spiraalvaas-helix". */
function current_path(): string
{
    $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (BASE_URL !== '' && str_starts_with($path, BASE_URL)) {
        $path = substr($path, strlen(BASE_URL));
    }
    return trim($path, '/');
}

/** Alleen interne paden toestaan (voorkomt doorsturen naar andere websites). */
function safe_path(?string $path, string $fallback = ''): string
{
    $path = (string) $path;
    return preg_match('#^[a-z0-9/_-]*$#i', $path) ? $path : $fallback;
}

// ---------- Meldingen (flash messages) ----------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- CSRF ----------

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

// ---------- Formulieren ----------

/** Getrimde tekst uit $_POST, maximaal $max tekens. */
function input(string $key, int $max = 255): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function field_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'field has-error' : 'field';
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<p class="field__error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>'
        : '';
}

function aria_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
}

function valid_postcode(string $postcode): bool
{
    return (bool) preg_match('/^[1-9][0-9]{3}\s?[A-Za-z]{2}$/', $postcode);
}

function normalize_postcode(string $postcode): string
{
    $p = strtoupper(preg_replace('/\s+/', '', $postcode));
    return strlen($p) === 6 ? substr($p, 0, 4) . ' ' . substr($p, 4) : $p;
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s()]{8,20}$/', $phone);
}

function valid_name(string $name): bool
{
    $name = trim($name);
    return mb_strlen($name) >= 2
        && mb_strlen($name) <= 100
        && (bool) preg_match('/^[\p{L}][\p{L}\p{M}\s\'’.\-]*$/u', $name);
}

function valid_city(string $city): bool
{
    $city = trim($city);
    return mb_strlen($city) >= 2
        && mb_strlen($city) <= 80
        && (bool) preg_match('/^[\p{L}][\p{L}\p{M}\s\'’.\-]*$/u', $city);
}

/** Controleert de adresvelden en vult $errors aan. */
function validate_address(array $data, array &$errors): void
{
    if (mb_strlen(trim($data['street'])) < 2) $errors['street'] = 'Vul je straatnaam in.';
    if (!preg_match('/^[1-9][0-9]{0,4}\s?[a-zA-Z0-9\-]{0,6}$/', $data['house_number'])) $errors['house_number'] = 'Vul een geldig huisnummer in, bijvoorbeeld 20A.';
    if (!valid_postcode($data['postcode'])) $errors['postcode'] = 'Vul een geldige postcode in, bijvoorbeeld 1234 AB.';
    if (!valid_city($data['city'])) $errors['city'] = 'Vul een geldige plaatsnaam in.';
}
