<?php
$role = currentRole();
$folderRole = str_replace('_', '-', $role);
$current = basename($_SERVER['PHP_SELF']);

$menus = [
    ROLE_RESIDENT => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['my-reports', 'my-reports.php', '📝', 'My Reports'],
        ['collection-schedule', 'collection-schedule.php', '📅', 'Collection Schedule'],
        ['announcements', 'announcements.php', '📢', 'Announcements'],
        ['my-requests', 'my-requests.php', '📦', 'My Requests'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
    ROLE_PUROK_OFFICER => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['collection-today', 'collection-today.php', '🗑️', 'Collection Today'],
        ['verify-reports', 'verify-reports.php', '✅', 'Verify Reports'],
        ['collection-schedule', 'collection-schedule.php', '📅', 'Collection Schedule'],
        ['announcements', 'announcements.php', '📢', 'Announcements'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
    ROLE_BARANGAY_SECRETARY => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['announcements', 'announcements.php', '📢', 'Announcements'],
        ['create-announcement', 'create-announcement.php', '➕', 'New Announcement'],
        ['resident-complaints', 'resident-complaints.php', '📋', 'Resident Complaints'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
    ROLE_STAFF => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['manage-reports', 'manage-reports.php', '📂', 'Manage Reports'],
        ['manage-requests', 'manage-requests.php', '📦', 'Manage Requests'],
        ['collection-monitor', 'collection-monitor.php', '🚛', 'Collection Monitor'],
        ['schedules', 'schedules.php', '📅', 'Schedules'],
        ['analytics', 'analytics.php', '📊', 'Analytics'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
    ROLE_ADMIN => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['manage-users', 'manage-users.php', '👥', 'Manage Users'],
        ['manage-puroks', 'manage-puroks.php', '🗺️', 'Puroks'],
        ['waste-guides', 'waste-guides.php', '📖', 'Waste Guides'],
        ['schedules', 'schedules.php', '📅', 'Schedules'],
        ['announcements', 'announcements.php', '📢', 'Announcements'],
        ['disposal-locations', 'disposal-locations.php', '📍', 'Disposal Locations'],
        ['audit-logs', 'audit-logs.php', '📜', 'Audit Logs'],
        ['system-settings', 'system-settings.php', '⚙️', 'System Settings'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
];

$items = $menus[$role] ?? [];
?>
<aside class="tw-sidebar" id="twSidebar">
    <div class="tw-sidebar-inner">
        <nav class="tw-nav">
            <!-- Home Button Added at Top -->
            <a class="tw-nav-item tw-nav-home" href="<?= url('pages/public/home.php') ?>">
                <span class="tw-nav-icon">🏡</span>
                <span class="tw-nav-label">Home Page</span>
            </a>

            <div class="tw-nav-divider"></div>

            <?php foreach ($items as [$key, $file, $icon, $label]):
                $isActive = $current === $file; ?>
                <a class="tw-nav-item <?= $isActive ? 'active' : '' ?>" href="<?= url("pages/$folderRole/$file") ?>">
                    <span class="tw-nav-icon"><?= $icon ?></span>
                    <span class="tw-nav-label"><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="tw-nav-divider"></div>

            <a class="tw-nav-item tw-nav-logout" href="<?= url('pages/logout.php') ?>">
                <span class="tw-nav-icon">🚪</span>
                <span class="tw-nav-label">Logout</span>
            </a>
        </nav>
    </div>
</aside>