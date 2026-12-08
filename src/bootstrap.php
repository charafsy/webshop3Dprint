<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set('Europe/Amsterdam');

// Basispad van de site: leeg bij Herd, bijv. /web/webshop3Dprint/public bij XAMPP
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

// Sessie voor winkelwagen en inloggen
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_name('vormlab_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL naar een CSS/JS-bestand met versienummer, zodat de browser na een wijziging de nieuwe versie laadt. */
function asset(string $path): string
{
    $file = __DIR__ . '/../public/' . ltrim($path, '/');
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function absolute_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function price(float $amount): string
{
    return '€' . number_format($amount, 2, ',', '.');
}

/** Kleur lichter (positief) of donkerder (negatief) maken, $amount tussen -1 en 1. */
function shade(string $hex, float $amount): string
{
    $hex = ltrim($hex, '#');
    $rgb = array_map('hexdec', str_split($hex, 2));
    foreach ($rgb as &$c) {
        $c = $amount >= 0 ? $c + (255 - $c) * $amount : $c * (1 + $amount);
        $c = max(0, min(255, (int) round($c)));
    }
    return sprintf('#%02x%02x%02x', ...$rgb);
}

require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/http.php';
require __DIR__ . '/lib/catalog.php';
require __DIR__ . '/lib/cart.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/orders.php';
require __DIR__ . '/lib/mailer.php';
require __DIR__ . '/includes/product-visual.php';
