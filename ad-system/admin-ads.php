<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

requireAdmin($pdo);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $adId = filter_input(INPUT_POST, 'ad_id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');

    if (!$adId || !in_array($action, ['approve', 'reject'], true)) {
        http_response_code(400);
        exit('Invalid request.');
    }

    $newStatus = $action === 'approve' ? 'active' : 'rejected';

    $stmt = $pdo->prepare(
        "UPDATE ads
         SET status = :status
         WHERE id = :id AND status = 'pending'"
    );
    $stmt->execute(['status' => $newStatus, 'id' => $adId]);

    $message = $stmt->rowCount() === 1
        ? 'Ad updated.'
        : 'That ad was not pending or could not be found.';
}

$stmt = $pdo->query(
    "SELECT a.id, a.name, a.zone, a.destination_url, a.image_path,
            a.alt_text, a.created_at, u.email
     FROM ads AS a
     JOIN users AS u ON u.id = a.owner_user_id
     WHERE a.status = 'pending'
     ORDER BY a.created_at ASC"
);
$ads = $stmt->fetchAll();

function adminAdsH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review ads</title>
    <style>
        body { max-width: 1000px; margin: 2rem auto; padding: 0 1rem;
               font: 16px/1.5 system-ui, sans-serif; }
        article { border: 1px solid #ccc; border-radius: 8px;
                  padding: 1rem; margin: 1rem 0; }
        img { max-width: 300px; max-height: 180px; object-fit: contain; }
    </style>
</head>
<body>
    <h1>Pending ads</h1>

    <?php if ($message !== ''): ?>
        <p><?= adminAdsH($message) ?></p>
    <?php endif; ?>

    <?php if (!$ads): ?>
        <p>No ads are waiting for review.</p>
    <?php else: ?>
        <?php foreach ($ads as $ad): ?>
            <article>
                <h2><?= adminAdsH((string) $ad['name']) ?></h2>
                <p>Advertiser: <?= adminAdsH((string) $ad['email']) ?></p>
                <p>Zone: <?= adminAdsH((string) $ad['zone']) ?></p>
                <p>
                    <img src="<?= adminAdsH((string) $ad['image_path']) ?>"
                         alt="<?= adminAdsH((string) $ad['alt_text']) ?>">
                </p>
                <p>
                    Destination:
                    <a href="<?= adminAdsH((string) $ad['destination_url']) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <?= adminAdsH((string) $ad['destination_url']) ?>
                    </a>
                </p>

                <?php foreach (['approve', 'reject'] as $action): ?>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf"
                               value="<?= adminAdsH(csrfToken()) ?>">
                        <input type="hidden" name="ad_id"
                               value="<?= (int) $ad['id'] ?>">
                        <button type="submit" name="action"
                                value="<?= adminAdsH($action) ?>">
                            <?= $action === 'approve' ? 'Approve' : 'Reject' ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
  

