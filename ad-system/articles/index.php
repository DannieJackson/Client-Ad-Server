<?php
declare(strict_types=1);
session_start();

$adsFile = __DIR__ . '/ads.json';

// Set these as environment variables on your server.
require __DIR__ . '/ads-config.php';

$user = ADS_ADMIN_USER;
$password = ADS_ADMIN_PASSWORD;

if ($user === '' || $password === '') {
    http_response_code(500);
    exit('Admin credentials are not configured.');
}

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    !hash_equals($user, $_SERVER['PHP_AUTH_USER']) ||
    !hash_equals($password, $_SERVER['PHP_AUTH_PW'])
) {
    header('WWW-Authenticate: Basic realm="Ad manager"');
    http_response_code(401);
    exit('Authentication required.');
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validHttpUrl(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL)
        && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
}

$ads = [];
if (is_file($adsFile)) {
    $loaded = json_decode((string) file_get_contents($adsFile), true);
    if (is_array($loaded)) {
        $ads = $loaded;
    }
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }

    $updatedAds = [];

    foreach (($_POST['ads'] ?? []) as $input) {
        if (!is_array($input) || !empty($input['delete'])) {
            continue;
        }

        $url = trim((string) ($input['url'] ?? ''));
        $image = trim((string) ($input['image'] ?? ''));
        $alt = trim((string) ($input['alt'] ?? ''));

        // Skip the unused blank row.
        if ($url === '' && $image === '' && $alt === '') {
            continue;
        }

        if (!validHttpUrl($url) || !validHttpUrl($image)) {
            $message = 'Each ad needs a valid http or https link URL and image URL.';
            break;
        }

        $updatedAds[] = [
            'url' => $url,
            'image' => $image,
            'alt' => $alt,
        ];
    }

    if ($message === '') {
        $json = json_encode(
            $updatedAds,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($json === false || file_put_contents($adsFile, $json, LOCK_EX) === false) {
            $message = 'Could not save ads.json. Check the file permissions.';
        } else {
            $ads = $updatedAds;
            $message = 'Ads saved.';
        }
    }
}

// Add one empty row for a new ad.
$rows = $ads;
$rows[] = ['url' => '', 'image' => '', 'alt' => ''];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Articles Ad Manager</title>
    <style>
        body { max-width: 900px; margin: 2rem auto; padding: 0 1rem;
               font: 16px/1.5 system-ui, sans-serif; color: #222; }
        .ad { border: 1px solid #ccc; border-radius: 8px;
              padding: 1rem; margin: 1rem 0; }
        label { display: block; margin: .8rem 0; }
        input[type="url"], input[type="text"] {
            box-sizing: border-box; display: block; width: 100%;
            padding: .6rem; margin-top: .25rem;
        }
        img { max-width: 180px; max-height: 120px; object-fit: contain; }
        button { padding: .65rem 1rem; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Articles Ad Manager</h1>

    <?php if ($message !== ''): ?>
        <p><?= h($message) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

        <?php foreach ($rows as $i => $ad): ?>
            <section class="ad">
                <h2>Ad <?= $i + 1 ?></h2>

                <?php if (!empty($ad['image'])): ?>
                    <p><img src="<?= h($ad['image']) ?>" alt=""></p>
                <?php endif; ?>

                <label>
                    Link URL
                    <input type="url" name="ads[<?= $i ?>][url]"
                           value="<?= h((string) ($ad['url'] ?? '')) ?>"
                           placeholder="https://example.com/product" required>
                </label>

                <label>
                    Image URL
                    <input type="url" name="ads[<?= $i ?>][image]"
                           value="<?= h((string) ($ad['image'] ?? '')) ?>"
                           placeholder="https://example.com/images/ad.jpg" required>
                </label>

                <label>
                    Image alt text
                    <input type="text" name="ads[<?= $i ?>][alt]"
                           value="<?= h((string) ($ad['alt'] ?? '')) ?>">
                </label>

                <?php if ($i < count($ads)): ?>
                    <label>
                        <input type="checkbox" name="ads[<?= $i ?>][delete]" value="1">
                        Remove this ad
                    </label>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <button type="submit">Save ads</button>
    </form>
</body>
</html>