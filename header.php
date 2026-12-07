<?php
declare(strict_types=1);

use App\Core\Session;
use App\Services\SettingsService;

$web = SettingsService::getWebsiteSettings();
$siteName = $web['site_name'] ?? 'ALNASRI';
$siteTitle = $pageTitle ?? ($web['site_title'] ?? 'ALNASRI – Student Registration System');
$primaryColor = $web['primary_color'] ?? '#0f5132';
$accentColor = $web['accent_color'] ?? '#d4a017';
$logoPath = $web['logo_path'] ?? '';
$faviconPath = $web['favicon_path'] ?? '';

$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');
$isStudentLoggedIn = !empty($_SESSION['student_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteTitle) ?></title>
    <meta name="description" content="<?= e($web['site_description'] ?? '') ?>">
    <?php if ($faviconPath && file_exists(ROOT_PATH . '/' . $faviconPath)): ?>
        <link rel="icon" href="<?= e($faviconPath) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
    <style>
        :root {
            --alnasri-primary: <?= e($primaryColor) ?>;
            --alnasri-accent: <?= e($accentColor) ?>;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark navbar-alnasri shadow-sm no-print">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <?php if ($logoPath && file_exists(ROOT_PATH . '/' . $logoPath)): ?>
                <img src="<?= e($logoPath) ?>" alt="<?= e($siteName) ?>" height="32" class="rounded">
            <?php else: ?>
                <i class="bi bi-mortarboard-fill"></i>
            <?php endif; ?>
            <span><?= e($siteName) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <?php if ($isStudentLoggedIn): ?>
                    <li class="nav-item"><a class="nav-link" href="student_dashboard.php">Student Dashboard</a></li>
                    <li class="nav-item"><a class="btn btn-outline-light btn-sm ms-lg-2" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="register.php">Student Registration</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Student Login</a></li>
                    <li class="nav-item"><a class="btn btn-warning btn-sm text-dark fw-semibold ms-lg-2" href="admin_login.php">Admin Portal</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="flex-grow-1">
    <?php if ($flashSuccess): ?>
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        </div>
    <?php endif; ?>
