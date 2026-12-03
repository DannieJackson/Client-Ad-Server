<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$adId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1) {
    http_response_code(404);
    exit('Ad not found.');
}

$stmt = $pdo->prepare(
    "SELECT destination_url
     FROM ads
     WHERE id = :id AND status = 'active'
     LIMIT 1"
);
$stmt->execute(['id' => $adId]);
$ad = $stmt->fetch();

if (!$ad) {
    http_response_code(404);
    exit('Ad not found.');
}

$destination = (string) $ad['destination_url'];
$scheme = parse_url($destination, PHP_URL_SCHEME);

if (
    !filter_var($destination, FILTER_VALIDATE_URL)
    || !in_array($scheme, ['http', 'https'], true)
) {
    http_response_code(400);
    exit('Invalid destination.');
}

try {
    $event = $pdo->prepare(
        "INSERT INTO ad_events (ad_id, event_type)
         VALUES (:ad_id, 'click')"
    );
    $event->execute(['ad_id' => $adId]);
} catch (Throwable $e) {
    error_log('Ad click tracking failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Click temporarily unavailable.');
}

header('Location: ' . $destination, true, 302);
exit;