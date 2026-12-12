<?php
/**
 * Role-aware sidebar. Includes only links relevant to the current role.
 */
$role = currentRole();
$current = basename($_SERVER['PHP_SELF']);

$menus = [
    ROLE_RESIDENT => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['report-waste', 'report-waste.php', '📝', 'Report Waste'],
        ['my-reports', 'my-reports.php', '📂', 'My Reports'],
        ['request-collection', 'request-collection.php', '🚛', 'Request Collection'],
        ['my-requests', 'my-requests.php', '📦', 'My Requests'],
        ['notifications', 'notifications.php', '🔔', 'Notifications'],
        ['profile', 'profile.php', '👤', 'Profile'],
    ],
    ROLE_PUROK_OFFICER => [
        ['dashboard', 'dashboard.php', '🏠', 'Dashboard'],
        ['verify-reports', 'verify-reports.php', '✅', 'Verify Reports'],
        ['markers', 'markers.php', '📍', 'Area Markers'],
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
    <nav class="tw-nav">
        <?php foreach ($items as [$key, $file, $icon, $label]):
            $isActive = $current === $file; ?>
            <a class="tw-nav-item <?= $isActive ? 'active' : '' ?>"
               href="<?= url("pages/$role/$file") ?>">
                <span class="tw-nav-icon"><?= $icon ?></span>
                <span class="tw-nav-label"><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
        <a class="tw-nav-item" href="<?= url('pages/logout.php') ?>">
            <span class="tw-nav-icon">↩︎</span>
            <span class="tw-nav-label">Logout</span>
        </a>
    </nav>
</aside>