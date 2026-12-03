<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = requireLogin($pdo);

$stmt = $pdo->prepare(
    "SELECT
         a.id,
         a.name,
         a.zone,
         a.status,
         a.created_at,
         COALESCE(SUM(CASE WHEN e.event_type = 'impression' THEN 1 ELSE 0 END), 0)
             AS impressions,
         COALESCE(SUM(CASE WHEN e.event_type = 'click' THEN 1 ELSE 0 END), 0)
             AS clicks
     FROM ads AS a
     LEFT JOIN ad_events AS e ON e.ad_id = a.id
     WHERE a.owner_user_id = :owner_id
     GROUP BY a.id, a.name, a.zone, a.status, a.created_at
     ORDER BY a.created_at DESC"
);
$stmt->execute(['owner_id' => $user['id']]);
$ads = $stmt->fetchAll();

$totalImpressions = 0;
$totalClicks = 0;

foreach ($ads as $ad) {
    $totalImpressions += (int) $ad['impressions'];
    $totalClicks += (int) $ad['clicks'];
}

function dashboardH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Advertiser dashboard</title>
    <style>
        body { max-width: 1000px; margin: 2rem auto; padding: 0 1rem;
               font: 16px/1.5 system-ui, sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-top: 1rem; }
        th, td { border: 1px solid #ccc; padding: .6rem; text-align: left; }
        .summary { display: flex; gap: 2rem; flex-wrap: wrap; }
    </style>
</head>
<body>
    <h1>Advertiser dashboard</h1>
    <p>Signed in as <?= dashboardH((string) $user['email']) ?></p>

    <form method="post" action="logout.php">
        <input type="hidden" name="csrf"
               value="<?= dashboardH(csrfToken()) ?>">
        <button type="submit">Sign out</button>
    </form>

    <div class="summary">
        <p>Total impressions: <strong><?= $totalImpressions ?></strong></p>
        <p>Total clicks: <strong><?= $totalClicks ?></strong></p>
    </div>

    <h2>Your ads</h2>

    <?php if (!$ads): ?>
        <p>You haven’t created any ads yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Zone</th>
                    <th>Status</th>
                    <th>Impressions</th>
                    <th>Clicks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ads as $ad): ?>
                    <tr>
                        <td><?= dashboardH((string) $ad['name']) ?></td>
                        <td><?= dashboardH((string) $ad['zone']) ?></td>
                        <td><?= dashboardH((string) $ad['status']) ?></td>
                        <td><?= (int) $ad['impressions'] ?></td>
                        <td><?= (int) $ad['clicks'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>