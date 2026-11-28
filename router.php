<?php

/**
 * Router for the PHP built-in server (docker-compose service "web"). It exists to
 * provide the two things a real Bitrix installation gives you for free: directory
 * indexes and the /bitrix/services/... endpoint of the D7 controller.
 */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// The Engine service URL, handled by the harness dispatcher.
if (preg_match('#^/bitrix/services/acme/discount/discount\.php$#', $path)) {
    require __DIR__ . '/dev/service.php';

    return true;
}

$candidate = __DIR__ . ($path === '/' ? '/index.php' : $path);

if (is_dir($candidate)) {
    $candidate = rtrim($candidate, '/') . '/index.php';
}

if (is_file($candidate) && str_ends_with($candidate, '.php')) {
    require $candidate;

    return true;
}

// Static files and 404s are left to the built-in server.
return false;
