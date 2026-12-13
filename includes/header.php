<?php
/**
 * Shared page header. Expects $pageTitle and optional $role.
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php'; // Ensure functions are loaded for notifications
$user = currentUser();
$role = $user['role'] ?? '';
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
<?php if (!empty($extraCss)): foreach ($extraCss as $css): ?>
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
    <div class="tw-header-right">
        <?php if (!empty($user)): ?>
            <?php include __DIR__ . '/notifications.php'; ?>
            <?php include __DIR__ . '/profile-dropdown.php'; ?>
        <?php endif; ?>
    </div>
</header>

<div class="tw-layout">
<?php if (!empty($user)): ?>
    <?php include __DIR__ . '/sidebar.php'; ?>
<?php endif; ?>
<main class="tw-main">