<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
startSecureSession();
$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM waste_categories WHERE category_id = ?');
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { http_response_code(404); exit('Not found'); }
$pageTitle = $c['name'];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($c['name']) ?> – TrashWise</title>
<link rel="stylesheet" href="<?= asset('css/public/guide-details.css') ?>">
</head><body>
<main style="max-width:760px;margin:2rem auto;padding:1rem;">
    <a href="<?= url('pages/public/waste-guide.php') ?>">← Back</a>
    <h1><?= e($c['name']) ?></h1>
    <p><?= e($c['description']) ?></p>
    <p><strong>Available as:</strong> <?= e($c['applies_to']) ?></p>
</main>
<script src="<?= asset('js/public/guide-details.js') ?>"></script>
</body></html>