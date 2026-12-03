<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/stats-helper.php';

$ads = loadAds();
$index = filter_input(INPUT_GET, 'i', FILTER_VALIDATE_INT);

if ($index === false || $index === null || !isset($ads[$index])) {
    http_response_code(404);
    exit('Ad not found.');
}

$ad = $ads[$index];
$url = (string) ($ad['url'] ?? '');
$scheme = parse_url($url, PHP_URL_SCHEME);

if (!filter_var($url, FILTER_VALIDATE_URL) ||
    !in_array($scheme, ['http', 'https'], true)) {
    http_response_code(400);
    exit('Invalid ad link.');
}

/* recordAdEvent($pdo, $ad, 'clicks'); ~ original code in the following. */

try {
        recordAdEvent($pdo, $ad, 'clicks', 'articles');
} catch (Throwable $e) {
    error_log('Ad click tracking failed: ' . $e->getMessage());
}

header('Location: ' . $url, true, 302);
exit;