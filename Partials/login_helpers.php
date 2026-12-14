<?php
require_once __DIR__ . '/forum_helpers.php';

//Only call after the database confirms, then account can sign in 
function finishGameLogin($username): void
{
    if (!is_string($username) || !preg_match('/^[a-zA-Z0-9_-]{3,30}$/D', $username)) {
        throw new RuntimeException('Missing account username.');
    }
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session error.');
    }
    $_SESSION = [
        'logged_in' => true,
        'login_name' => $username
    ];

    try {
        require_once __DIR__ . '/../distributed_log.php';
        distributedLog('Login successful at ' . date('c'));
    } catch (Throwable $e) {
        error_log('Login log unavailable');
    }
    forumRedirect('Dashboard.php');
}
