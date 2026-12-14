<?php
require_once __DIR__ . '/../Partials/forum_helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$username = forumUser();
if ($username === null) {
    forumRedirect('login.php');
}

if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(forumToken(), $_POST['csrf_token'])) {
    http_response_code(403);
    exit('Refresh your profile and try again.');
}
//Checkbox and password recevied, enabling or disabling 2fa
$password = $_POST['current_password'] ?? '';
$enabled = ($_POST['two_factor_enabled'] ?? '') === '1';
if (!is_string($password) || $password === '') {
    $_SESSION['factor_notice'] = 'Enter your current password.';
    forumRedirect('profile.php#two-factor');
}
try {
    //REQUEST
    $result = forumRequest([
        'type' => 'update_2fa',
        'username' => $username,
        'current_password' => $password,
        'two_factor_enabled' => $enabled
    ]);
    //simple check fr 
    if (is_array($result) && ($result['success'] ?? false) === true) {
        $_SESSION['factor_notice'] = $enabled ? 'Email verification enabled.' : 'Email verification disabled.';
        unset($_SESSION['forum_csrf']);
    } else {
        $_SESSION['factor_notice'] = 'Unable to save. Check your current password and try again.';
    }
} catch (Throwable $e) {
    $_SESSION['factor_notice'] = 'Unable to confirm the change. Reload your profile to check.';
}
forumRedirect('profile.php#two-factor');
