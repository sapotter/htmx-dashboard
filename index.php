<?php
// index.php
$twig = require_once 'bootstrap.php';

$page = $_GET['page'] ?? 'home';
$allowed_pages = ['home', 'reports', 'users', 'settings', 'example_form'];

if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

// If this is an HTMX request, return ONLY the content fragment
if (isset($_SERVER['HTTP_HX_REQUEST'])) {
    echo $twig->render("pages/{$page}.twig", [
        'current_page' => $page
    ]);
    exit;
}

// Otherwise, render full page (normal browser visit)
echo $twig->render('layout.twig', [
    'current_page' => $page,
    'page_content' => "pages/{$page}.twig"
]);
