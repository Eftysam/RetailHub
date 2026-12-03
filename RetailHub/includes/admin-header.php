<?php
/**
 * RetailHub - Admin Dashboard HTML Header & Layout Start
 */
requireAdmin();

$adminPageTitle = isset($pageTitle) && $pageTitle !== ''
    ? e($pageTitle) . ' | ' . APP_NAME . ' Admin'
    : 'Admin Dashboard | ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $adminPageTitle ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="rh-admin-body">
<div class="rh-admin-wrapper d-flex">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <div class="rh-admin-main flex-grow-1 d-flex flex-column min-vh-100">
        <header class="rh-admin-topbar bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebarOffcanvas" aria-controls="adminSidebarOffcanvas">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h5 mb-0 fw-bold text-navy"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                    <small class="text-muted d-none d-sm-inline">RetailHub Store Management &bull; Currency: ৳ BDT</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= e(url('index.php')) ?>" class="btn btn-outline-navy btn-sm rounded-pill px-3" target="_blank">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Storefront
                </a>
                <div class="dropdown">
                    <button class="btn btn-navy btn-sm dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-shield-lock me-1 text-accent"></i> <?= e(currentUserName()) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><a class="dropdown-item" href="<?= e(url('admin/dashboard.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('admin/analytics.php')) ?>"><i class="bi bi-graph-up me-2"></i>Sales Analytics</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            <?= renderFlashMessages() ?>
