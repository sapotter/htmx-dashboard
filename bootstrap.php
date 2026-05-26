<?php
// bootstrap.php

// IMPORTANT: Load Composer autoloader FIRST
require_once __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/csrf.php';

session_start();

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$loader = new FilesystemLoader(__DIR__ . '/templates');

$twig = new Environment($loader, [
    'cache' => __DIR__ . '/var/cache/twig',
    'debug' => true,           // Change to false in production
]);

// Make CSRF token available globally
$twig->addGlobal('csrf_token', get_csrf_token());

return $twig;
