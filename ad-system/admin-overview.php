<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

requireAdmin($pdo);

$eventStmt = $pdo->query(
    "SELECT
         COALESCE(SUM(event_type = 'impression'), 0) AS impressions,
         COALESCE(SUM(event_type = 'click'), 0) AS clicks
     FROM ad_events"
);
$events = $eventStmt->fetch();

$adStmt = $pdo->query(
    "SELECT
         COUNT(*) AS total_ads,
         COALESCE(SUM(status = 'pending'), 0) AS pending_ads,
         COALESCE(SUM(status = 'active'), 0) AS active_ads
     FROM ads"
);
$adCounts = $adStmt->fetch();

$walletStmt = $pdo->query(
    "SELECT
         COALESCE(SUM(CASE WHEN transaction_type = 'top_up'
                           THEN amount_cents ELSE 0 END), 0) AS topups_cents,
         COALESCE(SUM(CASE WHEN transaction_type = 'ad_charge'
                           THEN amount_cents ELSE 0 END), 0) AS ad_charges_cents
     FROM wallet_transactions"
);
$wallet = $walletStmt->fetch();

function adminOverviewH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dollarsFromCents(int|string $cents): string
{
    return number_format(((int) $cents) / 100, 2);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin overview</title>
</head>
<body>
    <h1>Admin overview</h1>

    <h2>Ad activity</h2>
    <p>Total impressions: <?= (int) $events['impressions'] ?></p>
    <p>Total clicks: <?= (int) $events['clicks'] ?></p>

    <h2>Ads</h2>
    <p>Total ads: <?= (int) $adCounts['total_ads'] ?></p>
    <p>Pending review: <?= (int) $adCounts['pending_ads'] ?></p>
    <p>Active: <?= (int) $adCounts['active_ads'] ?></p>

    <h2>Wallet ledger (USD)</h2>
    <p>Recorded top-ups: $<?= adminOverviewH(
        dollarsFromCents($wallet['topups_cents'])
    ) ?></p>
    <p>Recorded ad charges: $<?= adminOverviewH(
        dollarsFromCents($wallet['ad_charges_cents'])
    ) ?></p>

    <p><a href="admin-ads.php">Review pending ads</a></p>

    <form method="post" action="logout.php">
        <input type="hidden" name="csrf"
               value="<?= adminOverviewH(csrfToken()) ?>">
        <button type="submit">Sign out</button>
    </form>
</body>
</html>
  