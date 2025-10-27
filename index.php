<?php
require_once __DIR__ . '/app/Controllers/UserController.php';

$controller = new UserController();
$action = $_GET['action'] ?? 'index';
$id = $_GET['id'] ?? null;

switch ($action) {
    case 'create': $controller->create(); break;
    case 'store': $controller->store(); break;
    default: $controller->index(); break;
}
?>