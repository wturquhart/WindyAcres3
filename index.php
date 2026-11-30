<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$allowed = ['home', 'guide', 'reserve', 'contact', 'thanks'];

$page = isset($_GET['p']) ? strtolower(trim((string) $_GET['p'])) : 'home';
if ($page === '') {
    $page = 'home';
}
if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    $page = '404';
}

require APP_ROOT . '/pages/' . $page . '.php';