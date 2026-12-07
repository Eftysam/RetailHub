<?php
/**
 * RetailHub - Admin Product Management Entrypoint (MVC)
 */
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
require_once __DIR__ . '/../mvc/controllers/ProductController.php';

$controller = new ProductController($pdo);
$controller->index();
