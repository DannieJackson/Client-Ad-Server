<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ads-config.php';

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    !hash_equals(ADS_ADMIN_USER, $_SERVER['PHP_AUTH_USER']) ||
    !hash_equals(ADS_ADMIN_PASSWORD, $_SERVER['PHP_AUTH_PW'])
) {
    header('WWW-Authenticate: Basic realm="Ad Statistics"');
    http_response_code(401);
    exit('Authentication required.');
}

$stmt = $pdo->prepare(
    'SELECT ad_url, impressions, clicks
     FROM ad_stats
     WHERE zone = :zone
     ORDER BY ad_url'
);

/* Added Search Function here. */

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        'SELECT zone, ad_url, ad_image, impressions, clicks
         FROM ad_stats
         WHERE ad_url LIKE :search
         ORDER BY zone, ad_url'
    );
    $stmt->execute(['search' => '%' . $search . '%']);
} else {
    $stmt = $pdo->query(
        'SELECT zone, ad_url, ad_image, impressions, clicks
         FROM ad_stats
         ORDER BY zone, ad_url'
    );
}

$rows = $stmt->fetchAll();

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ad Statistics</title>
</head>
<body>

<!-- Added Search Function -->
<form method="get">
    <label>
        Search ad link:
        <input type="search" name="q"
               value="<?= h($search) ?>"
               placeholder="Enter part of an ad URL">
    </label>
    <button type="submit">Search</button>
    <a href="stats.php">Show all</a>
</form>
<!-- End of added Search Function -->
    <h1>Ad Statistics</h1>
<p style="text-align: justify;">&nbsp; &nbsp;Ads statistics can be compared in terms of views versus clicks, where the clicks are divided by the views to produce a ratio, and then computed to percentage in terms of an ad's performance.&nbsp;Studies of ad ratios in terms of clicks versus views can help to make predictive plans for advertising.&nbsp;&nbsp;</p>

    <?php if (!$rows): ?>
        <p>No tracked ads yet. Ad totals will appear after ads are served or clicked.</p>
   
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>Ad link</th>
                    <th>Impressions</th>
                    <th>Clicks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= h($row['zone']) ?></td>
                        <td><?= h($row['ad_url']) ?></td>
                        <td><?= (int) $row['impressions'] ?></td>
                        <td><?= (int) $row['clicks'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>