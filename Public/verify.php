<?php
require_once __DIR__ . '/../Partials/login_helpers.php';
header('Cache-Control: no-store');
//Dont store the verification page
//Also challenge is like new check for authentication, different from session logged in other files
//more on db 
if (forumUser() !== null) {
    forumRedirect('Dashboard.php');
}

$challenge = $_SESSION['challenge'] ?? [];
if (empty($challenge['token']) || time() >= ($_SESSION['expires'] ?? 0)) {
    unset($_SESSION['challenge'], $_SESSION['expires']);
    forumRedirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(forumToken(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Refresh and try again.');
    }

    $code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
    if (!preg_match('/^[0-9]{6}$/D', $code)) {
        $error = 'Enter all six digits.';
    } else {
        try {
            //REQUEST
            $result = forumRequest([
                'type' => 'verify_login',
                'token' => $challenge['token'],
                'code' => $code
            ]);

            if (is_array($result) && ($result['verified'] ?? false) === true) {
                finishGameLogin($result['username'] ?? null);
            }

            if (in_array($result['status'] ?? '', ['expired', 'locked'], true)) {
                unset($_SESSION['challenge'], $_SESSION['expires']);
                $_SESSION['login_notice'] = 'Code expired or attempt limit reached. Sign in again.';
                forumRedirect('login.php');
            }
            $error = 'Code invalid or expired. After three failed attempts, sign in again.';
        } catch (Throwable $e) {
            $error = 'Verification unavailable. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/../Partials/head.php'; ?>
    <title>Verify sign-in</title>
</head>
<body>
<main class="card form-box p-4 mx-auto mt-5" style="max-width:28rem">
    <h1>Verify sign-in</h1>
    <p>Enter the six-digit code sent to your email. You have five minutes and three attempts.</p>
    <?php if ($error !== ''): ?>
        <p class="alert alert-danger" role="alert"><?= forumEscape($error) ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= forumToken() ?>">
        <label for="code">One-time code</label>
        <input id="code" name="code" type="text" class="form-control mb-3"
               inputmode="numeric" autocomplete="one-time-code"
               maxlength="6" pattern="[0-9]{6}" required autofocus>
        <button class="btn btn-main w-100" type="submit">Verify</button>
    </form>
    <a class="mt-3" href="login.php">Start again</a>
</main>
</body>
</html>
