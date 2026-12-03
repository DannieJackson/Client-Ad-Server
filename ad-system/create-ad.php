<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = requireLogin($pdo);

// Keep this list aligned with the zones you actually serve.
$allowedZones = ['main', 'mobile', 'articles', 'sidebar'];

$error = '';
$name = '';
$zone = '';
$destinationUrl = '';
$altText = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $zone = (string) ($_POST['zone'] ?? '');
    $destinationUrl = trim((string) ($_POST['destination_url'] ?? ''));
    $altText = trim((string) ($_POST['alt_text'] ?? ''));

    if (!verifyCsrfToken($_POST['csrf'] ?? null)) {
        $error = 'Please reload the page and try again.';
    } elseif ($name === '' || strlen($name) > 160) {
        $error = 'Enter an ad name of 1–160 characters.';
    } elseif (!in_array($zone, $allowedZones, true)) {
        $error = 'Choose a valid ad zone.';
    } elseif (
        !filter_var($destinationUrl, FILTER_VALIDATE_URL)
        || !in_array(parse_url($destinationUrl, PHP_URL_SCHEME), ['http', 'https'], true)
        || strlen($destinationUrl) > 2048
    ) {
        $error = 'Enter a valid http or https destination URL (up to 2048 characters).';
    } elseif (strlen($altText) > 255) {
        $error = 'Alt text must be 255 characters or fewer.';
    } elseif (
        !isset($_FILES['image'])
        || $_FILES['image']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Choose an image file smaller than 2 MB.';
    } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        $error = 'The image must be no larger than 2 MB.';
    } else {
        $tmpPath = $_FILES['image']['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];

        $imageInfo = @getimagesize($tmpPath);

        if (
            !isset($allowedTypes[$mime])
            || $imageInfo === false
            || !is_uploaded_file($tmpPath)
        ) {
            $error = 'Upload a valid JPEG, PNG, GIF, or WebP image.';
        } else {
            $uploadDir = __DIR__ . '/uploads';

            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $error = 'Could not prepare the image upload directory.';
            } elseif (!is_writable($uploadDir)) {
                $error = 'The image upload directory is not writable.';
            } else {
                $filename = bin2hex(random_bytes(24)) . '.' . $allowedTypes[$mime];
                $storedPath = $uploadDir . '/' . $filename;
                $dbImagePath = 'uploads/' . $filename;

                if (!move_uploaded_file($tmpPath, $storedPath)) {
                    $error = 'The image could not be saved.';
                } else {
                    try {
                        $stmt = $pdo->prepare(
                            "INSERT INTO ads
                                (owner_user_id, zone, name, destination_url,
                                 image_path, alt_text, status)
                             VALUES
                                (:owner_id, :zone, :name, :destination_url,
                                 :image_path, :alt_text, 'pending')"
                        );
                        $stmt->execute([
                            'owner_id' => $user['id'],
                            'zone' => $zone,
                            'name' => $name,
                            'destination_url' => $destinationUrl,
                            'image_path' => $dbImagePath,
                            'alt_text' => $altText,
                        ]);

                        header('Location: dashboard.php');
                        exit;
                    } catch (Throwable $e) {
                        // Remove the file if its database record wasn't saved.
                        @unlink($storedPath);
                        error_log('Ad creation failed: ' . $e->getMessage());
                        $error = 'The ad could not be saved. Please try again.';
                    }
                }
            }
        }
    }
}

function createAdH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create an ad</title>
</head>
<body>
    <h1>Create an ad</h1>

    <?php if ($error !== ''): ?>
        <p><?= createAdH($error) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf"
               value="<?= createAdH(csrfToken()) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

        <label>
            Ad name
            <input type="text" name="name" maxlength="160" required
                   value="<?= createAdH($name) ?>">
        </label>

        <label>
            Zone
            <select name="zone" required>
                <option value="">Choose a zone</option>
                <?php foreach ($allowedZones as $option): ?>
                    <option value="<?= createAdH($option) ?>"
                        <?= $zone === $option ? 'selected' : '' ?>>
                        <?= createAdH($option) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Destination URL
            <input type="url" name="destination_url" maxlength="2048"
                   placeholder="https://example.com/" required
                   value="<?= createAdH($destinationUrl) ?>">
        </label>

        <label>
            Image (JPEG, PNG, GIF, or WebP; maximum 2 MB)
            <input type="file" name="image"
                   accept="image/jpeg,image/png,image/gif,image/webp" required>
        </label>

        <label>
            Image alt text
            <input type="text" name="alt_text" maxlength="255"
                   value="<?= createAdH($altText) ?>">
        </label>

        <button type="submit">Submit ad for review</button>
    </form>

    <p><a href="dashboard.php">Back to dashboard</a></p>
</body>
</html>