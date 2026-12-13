<?php
/**
 * Shared page header. Expects $pageTitle and optional $role.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php'; // Ensure functions are loaded for notifications

$user = currentUser();
$role = $user['role'] ?? '';

// CRITICAL FIX: Convert database role (e.g., 'purok_officer') to folder name (e.g., 'purok-officer')
$folderRole = str_replace('_', '-', $role);

// Ensure we have a valid dashboard URL for logged-in users
$dashboardUrl = !empty($role) ? url("pages/$folderRole/dashboard.php") : url('pages/login.php');
$profileUrl = !empty($role) ? url("pages/$folderRole/profile.php") : url('pages/login.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? 'TrashWise') . ' – ' . APP_NAME) ?></title>
    <link rel="icon" href="<?= asset('images/branding/trashwise-logo.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/profile-dropdown.css') ?>">
    <?php if (!empty($extraCss)):
        foreach ($extraCss as $css): ?>
            <link rel="stylesheet" href="<?= e($css) ?>">
        <?php endforeach; endif; ?>
</head>

<body data-role="<?= e($role) ?>">

    <header class="tw-header">
        <div class="tw-header-left">
            <button class="tw-burger" aria-label="Toggle sidebar" id="twBurger">☰</button>
            <a href="<?= url('index.php') ?>" class="tw-brand">
                <img src="<?= asset('images/branding/trashwise-logo.png') ?>" alt="TrashWise" class="tw-logo">
                <span class="tw-brand-text">TrashWise</span>
            </a>
        </div>

        <!-- Public Navigation for Homepage/Guest view if needed -->
        <?php if (empty($user) || (isset($isPublicPage) && $isPublicPage)): ?>
            <nav class="tw-public-nav">
                <a href="<?= url('pages/public/home.php') ?>">Home</a>
                <a href="<?= url('pages/public/about.php') ?>">About</a>
                <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
                <a href="<?= url('pages/public/waste-guide.php') ?>">Waste Guide</a>
                <a href="<?= url('pages/public/disposal-locations.php') ?>">Locations</a>
                <div class="nav-divider"></div>
                <?php if (!empty($user)): ?>
                    <a href="<?= $dashboardUrl ?>" class="btn-primary">Dashboard</a>
                    <a href="<?= $profileUrl ?>" class="btn-outline">Profile</a>
                <?php else: ?>
                    <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
                    <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <div class="tw-header-right">
            <?php if (!empty($user)): ?>
                <?php include __DIR__ . '/notifications.php'; ?>
                <?php include __DIR__ . '/profile-dropdown.php'; ?>
            <?php endif; ?>
        </div>
    </header>

    <div class="tw-layout">
        <?php if (!empty($user) && (!isset($isPublicPage) || !$isPublicPage)): ?>
            <?php include __DIR__ . '/sidebar.php'; ?>
        <?php endif; ?>
        <main class="tw-main">