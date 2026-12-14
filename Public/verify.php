<?php
require_once __DIR__.'/../Partials/forum_helpers.php';
header('Cache-Control: no-store');
//Dont store the verification page
//Also challenge is like new check for authentication, different from session logged in other files
//more on db 
$challenge = $_SESSION['challenge'] ?? null;
if (!$challenge || time() >= ($_SESSION['expires'] ?? 0)) {
    unset($_SESSION['challenge'], $_SESSION['expires']);
    forumRedirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(forumToken(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Refresh and try again.');
    }
    $code = trim((string)($_POST['code'] ?? ''));
    try {
       //REQUEST
        $result = forumRequest([
            'type' => 'verify_login',
            'token' => $challenge['token'],
            'code' => $code
        ]);

        //Session creation through verification
        if (
            ($result['verified'] ?? false) === true &&
            !empty($result['username'])
        ) {
            session_regenerate_id(true);

            $_SESSION = [
                'logged_in' => true,
                'login_name' => $result['username']
            ];
            
            try {
                require_once __DIR__.'/../distributed_log.php';
                distributedLog('Login successful at '.date('c'));
            } catch (Throwable $e) {
                error_log('Login log unavailable');
            }
            forumRedirect('Dashboard.php');
        }
        $error = 'Code invalid or expired. After five failed attempts, sign in again.';
    } catch (Throwable $e) {
        $error = 'Verification unavailable. Please sign in again.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify sign-in</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<main class="card form-box" style="max-width:28rem;margin:10vh auto;padding:2rem">
    <h1>Verify sign-in</h1>
    <p>
    <?php if ($challenge['printed']) { ?>
        Enter an unused code from your printed list.
    <?php } else { ?>
        Enter the six-digit code sent to your account email.
    <?php } ?>

    You have five minutes.
    </p>
    <p role="alert"><?= forumEscape($error) ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= forumToken() ?>">
        <label for="code">One-time code</label>
        <input id="code" name="code" autocomplete="one-time-code" required autofocus
               pattern="<?= $challenge['printed'] ? '[a-f0-9]{20}' : '[0-9]{6}' ?>">
        <button class="btn btn-main">Verify</button>
    </form>
    <p><a href="login.php">Start again</a></p>
</main>
</body>
</html>
