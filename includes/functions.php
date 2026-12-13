<?php
/**
 * Domain functions – reusable business logic, DB operations.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/helpers.php';

/* ------------------------------------------------------------------ */
/* Audit & Notifications                                               */
/* ------------------------------------------------------------------ */
function logAudit(?int $userId, string $action, ?string $entityType = null,
                 ?int $entityId = null, string $description = ''): void
{
    $pdo = db();
    $stmt = $pdo->prepare('
        INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $userId, $action, $entityType, $entityId, $description,
        clientIp(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

function notifyUser(int $userId, string $title, string $message,
                    string $type = 'system', ?string $link = null): void
{
    $stmt = db()->prepare('
        INSERT INTO notifications (user_id, title, message, type, link_url)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function recordStatusChange(string $entityType, int $entityId,
                            ?string $oldStatus, string $newStatus,
                            int $changedBy, ?string $reason = null): void
{
    $stmt = db()->prepare('
        INSERT INTO status_history (entity_type, entity_id, old_status, new_status, changed_by, reason)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$entityType, $entityId, $oldStatus, $newStatus, $changedBy, $reason]);
}

/* ------------------------------------------------------------------ */
/* Lookup helpers                                                      */
/* ------------------------------------------------------------------ */
function getAllPuroks(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM puroks';
    if ($activeOnly) $sql .= ' WHERE is_active = 1';
    $sql .= ' ORDER BY purok_id';
    return db()->query($sql)->fetchAll();
}

function getCategories(string $for = 'report'): array
{
    $stmt = db()->prepare("
        SELECT * FROM waste_categories
        WHERE is_active = 1 AND applies_to IN (?, 'both')
        ORDER BY sort_order, name
    ");
    $stmt->execute([$for]);
    return $stmt->fetchAll();
}

/**
 * Get full user details including their role and purok.
 */
function getUserById(int $id): ?array
{
    $stmt = db()->prepare('
        SELECT u.*, r.role_key, r.role_name, p.name AS purok_name
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        LEFT JOIN puroks p ON p.purok_id = u.purok_id
        WHERE u.user_id = ?
    ');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/* ------------------------------------------------------------------ */
/* Reports                                                             */
/* ------------------------------------------------------------------ */
function getReportById(int $id): ?array
{
    $stmt = db()->prepare('
        SELECT r.*, c.name AS category_name, p.name AS purok_name,
               CONCAT(u.first_name," ",u.last_name) AS reporter_name,
               u.email AS reporter_email, u.phone AS reporter_phone,
               CONCAT(a.first_name," ",a.last_name) AS assignee_name
        FROM waste_reports r
        JOIN waste_categories c ON c.category_id = r.category_id
        JOIN puroks p           ON p.purok_id    = r.purok_id
        JOIN users u            ON u.user_id     = r.reporter_id
        LEFT JOIN users a       ON a.user_id     = r.assigned_to
        WHERE r.report_id = ?
    ');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getReportAttachments(int $reportId): array
{
    $stmt = db()->prepare('SELECT * FROM report_attachments WHERE report_id = ?');
    $stmt->execute([$reportId]);
    return $stmt->fetchAll();
}

function getReportHistory(int $reportId): array
{
    $stmt = db()->prepare('
        SELECT h.*, CONCAT(u.first_name," ",u.last_name) AS actor_name
        FROM status_history h
        JOIN users u ON u.user_id = h.changed_by
        WHERE h.entity_type = "report" AND h.entity_id = ?
        ORDER BY h.created_at ASC
    ');
    $stmt->execute([$reportId]);
    return $stmt->fetchAll();
}

/* ------------------------------------------------------------------ */
/* Requests                                                            */
/* ------------------------------------------------------------------ */
function getRequestById(int $id): ?array
{
    $stmt = db()->prepare('
        SELECT rq.*, c.name AS category_name, p.name AS purok_name,
               CONCAT(u.first_name," ",u.last_name) AS requester_name,
               u.email AS requester_email, u.phone AS requester_phone,
               CONCAT(a.first_name," ",a.last_name) AS assignee_name
        FROM collection_requests rq
        JOIN waste_categories c ON c.category_id = rq.category_id
        JOIN puroks p           ON p.purok_id    = rq.purok_id
        JOIN users u            ON u.user_id     = rq.requester_id
        LEFT JOIN users a       ON a.user_id     = rq.assigned_to
        WHERE rq.request_id = ?
    ');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getRequestHistory(int $requestId): array
{
    $stmt = db()->prepare('
        SELECT h.*, CONCAT(u.first_name," ",u.last_name) AS actor_name
        FROM status_history h
        JOIN users u ON u.user_id = h.changed_by
        WHERE h.entity_type = "request" AND h.entity_id = ?
        ORDER BY h.created_at ASC
    ');
    $stmt->execute([$requestId]);
    return $stmt->fetchAll();
}

/* ------------------------------------------------------------------ */
/* Notifications                                                       */
/* ------------------------------------------------------------------ */
function getUnreadNotifications(int $userId, int $limit = 10): array
{
    $stmt = db()->prepare('
        SELECT * FROM notifications
        WHERE user_id = ? AND is_read = 0
        ORDER BY created_at DESC LIMIT ?
    ');
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getUnreadNotificationCount(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function markNotificationRead(int $notificationId, int $userId): void
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?');
    $stmt->execute([$notificationId, $userId]);
}

/* ------------------------------------------------------------------ */
/* File uploads                                                        */
/* ------------------------------------------------------------------ */
function saveUploadedImage(array $file, string $subdir): ?string
{
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_IMAGE_SIZE) return null;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) return null;

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };

    // If subdir is 'reports', save to the new 'report-evidence' folder
    $folder = ($subdir === 'reports') ? 'report-evidence' : $subdir;
    $dir = __DIR__ . '/../assets/images/' . $folder;
    
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return null;

    return $folder . '/' . $name;
}