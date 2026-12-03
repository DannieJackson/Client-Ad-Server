<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$allowedZones = ['main', 'mobile', 'articles', 'sidebar'];
$zone = (string) ($_GET['zone'] ?? '');

if (!in_array($zone, $allowedZones, true)) {
    http_response_code(400);
    exit('Invalid zone.');
}

$stmt = $pdo->prepare(
    "SELECT id, image_path, alt_text
     FROM ads
     WHERE zone = :zone AND status = 'active'
     ORDER BY RAND()
     LIMIT 1"
);
$stmt->execute(['zone' => $zone]);
$ad = $stmt->fetch();

if (!$ad) {
    http_response_code(204);
    exit;
}

try {
    $event = $pdo->prepare(
        "INSERT INTO ad_events (ad_id, event_type)
         VALUES (:ad_id, 'impression')"
    );
    $event->execute(['ad_id' => $ad['id']]);
} catch (Throwable $e) {
    error_log('Ad impression tracking failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Ad temporarily unavailable.');
}

function serveAdH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$imageUrl = '/' . ltrim((string) $ad['image_path'], '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Advertisement</title>
    <style>
        html, body { margin: 0; padding: 0; }
        img { display: block; max-width: 100%; height: auto; }
    </style>
</head>
<body>
    <a href="click-ad.php?id=<?= (int) $ad['id'] ?>"
       target="_blank" rel="noopener noreferrer">
        <img src="<?= serveAdH($imageUrl) ?>"
             alt="<?= serveAdH((string) $ad['alt_text']) ?>">
    </a>
</body>
</html>

              