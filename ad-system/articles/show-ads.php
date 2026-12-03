<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/stats-helper.php';

$ads = loadAds();

if (!$ads) {
    http_response_code(503);
    exit('No ads are available.');
}

$index = random_int(0, count($ads) - 1);
$ad = $ads[$index];

try {
    recordAdEvent($pdo, $ad, 'impressions', 'articles');
} catch (Throwable $e) {
    error_log('Ad impression tracking failed: ' . $e->getMessage());
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<a href="click.php?i=<?= $index ?>"
   target="_blank" rel="noopener noreferrer">
    <img src="<?= h((string) $ad['image']) ?>"
         alt="<?= h((string) ($ad['alt'] ?? '')) ?>"
         style="max-width:100%; height:auto;">
</a>