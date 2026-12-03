<?php
function loadAds(): array
{
    $ads = json_decode(
        (string) @file_get_contents(__DIR__ . '/ads.json'),
        true
    );

    return is_array($ads) ? array_values($ads) : [];
}

function recordAdEvent(PDO $pdo, array $ad, string $event): void
{
    if (!in_array($event, ['impressions', 'clicks'], true)) {
        return;
    }

    $url = (string) ($ad['url'] ?? '');
    $key = hash('sha256', $url);

    $sql = "
        INSERT INTO ad_stats (ad_key, ad_url, {$event})
        VALUES (:ad_key, :ad_url, 1)
        ON DUPLICATE KEY UPDATE
            ad_url = VALUES(ad_url),
            {$event} = {$event} + 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['ad_key' => $key, 'ad_url' => $url]);
}