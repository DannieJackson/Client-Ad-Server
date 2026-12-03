<?php
/**
 * Family Market CMS - CLient Ad Server Developer: Dannie Jackson Copyright 2026 All Rights Reserved
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $token = $_POST['csrf'] ?? null;

    if (!verifyCsrfToken($token)) {
        $error = 'Please reload the page and try again.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, password_hash, status
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (
            $user
            && $user['status'] === 'active'
            && password_verify($password, $user['password_hash'])
        ) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['csrf']);

            header('Location: dashboard.php');
            exit;
        }

        $error = 'Email or password is incorrect.';
    }
}
?>


<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in</title>
</head>
<body>
    <h1>Sign in</h1>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf"
               value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

        <label>
            Email
            <input type="email" name="email" required autocomplete="email"
                   value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        </label>

        <label>
            Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>

        <button type="submit">Sign in</button>
    </form>

    <p><a href="register.php">Create an account</a></p>
</body>
</html>
