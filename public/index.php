<?php
/**
 * Front controller: alle verzoeken komen hier binnen en worden naar de juiste pagina gestuurd.
 * Werkt met Laravel Herd (nginx) en met Apache (via .htaccess).
 */
require __DIR__ . '/../src/bootstrap.php';

$path = current_path();

// Oude adressen zoals /shop.php doorsturen naar /shop
if (str_ends_with($path, '.php')) {
    $clean = substr($path, 0, -4);
    header('Location: ' . url($clean === 'index' ? '' : $clean), true, 301);
    exit;
}

// Elk POST-formulier moet een geldig CSRF-token meesturen
if (is_post() && !verify_csrf()) {
    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'Je sessie is verlopen. Vernieuw de pagina en probeer het opnieuw.'], 419);
    }
    flash('error', 'Je sessie is verlopen. Probeer het opnieuw.');
    redirect(safe_path($path));
}

$routes = [
    ''                     => 'home',
    'shop'                 => 'shop',
    'over-ons'             => 'over-ons',
    'contact'              => 'contact',
    'winkelwagen'          => 'cart',
    'afrekenen'            => 'checkout',
    'inloggen'             => 'login',
    'registreren'          => 'register',
    'uitloggen'            => 'logout',
    'account'              => 'account',
    'algemene-voorwaarden' => 'legal-terms',
    'privacy'              => 'legal-privacy',
    'retourneren'          => 'legal-returns',
];

// Routes met een variabel deel: patroon => [pagina, naam van de parameter]
$patterns = [
    '#^product/([a-z0-9-]+)$#'                => ['product', 'slug'],
    '#^bestelling/(VL[0-9]{2}-[0-9]{5})$#'    => ['order', 'nummer'],
    '#^account/bestellingen/(VL[0-9]{2}-[0-9]{5})$#' => ['account-order', 'nummer'],
];

$page_file = $routes[$path] ?? null;
if ($page_file === null) {
    foreach ($patterns as $regex => [$file, $param]) {
        if (preg_match($regex, $path, $m)) {
            $_GET[$param] = $m[1];
            $page_file = $file;
            break;
        }
    }
}

try {
    require __DIR__ . '/../src/pages/' . ($page_file ?? '404') . '.php';
} catch (PDOException $e) {
    error_log('Databasefout: ' . $e->getMessage());
    require __DIR__ . '/../src/pages/503.php';
}
