<?php
//Tyler look at IT202 repo 
//Added a redirect to dashboard this time due to addition of reecommendations 
require_once __DIR__.'/../Partials/forum_helpers.php';
header('Cache-Control: no-store');
if (!empty($_SESSION['logged_in'])) {
    forumRedirect('Dashboard.php');
}
require_once __DIR__ . "/../rabbitMQLib.inc";

$email = "";
$message = "";
$messageType = "";

// PHP validation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(forumToken(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Refresh the login page and try again.');
    }
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $hasError = false;

    if (empty($email)) {
        $message = "Email/Username must not be empty.";
        $messageType = "danger";
        $hasError = true;
    }

    if (str_contains($email, "@")) {

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Checks email validation
            $message = "Invalid email address.";
            $messageType = "danger";
            $hasError = true;
        }

    } else {

        if (!preg_match("/^[a-zA-Z0-9_-]{3,30}$/", $email)) {
            $message = "Username must be lowercase, alphanumeric, and can only contain _ or -.";
            $messageType = "danger";
            $hasError = true;
        }
    }

    if ($password === "") {
        $message = "Password must not be empty.";
        $messageType = "danger";
        $hasError = true;
    }
    //Rabbit mq stuff 
    if (!$hasError) {

        try {
            $client = new rabbitMQClient(
                __DIR__ . "/../testRabbitMQDatabase.ini",
                "databaseServer"
            );

            //DB Request 
            $request = [
                "type" => "login",
                "username" => $email,
                "password" => $password
            ];
            $response = $client->send_request($request);

            //Section change, before was checking if your log in name and email matched to get on the website
            //Section change, new addition, added 2FA verification through verify.php, 
            if (is_array($response) && ($response['status'] ?? '') === 'pending') {
                session_regenerate_id(true);
                $_SESSION = ['challenge'=>$response, 'expires'=>time()+300];
                forumRedirect('verify.php');
            }
            $message = match ($response['status'] ?? '') {
                'wait' => 'Wait one minute before requesting another code.',
                'empty' => 'Contact the administrator for a new printed code list.',
                'unavailable' => 'Verification unavailable. Contact the administrator.',
                default => 'Invalid username/email or password.'
            };
            $messageType = 'danger';
        } catch (Throwable $e) {
            error_log("RabbitMQ login error: " . $e->getMessage());
            $message = "Unable to contact the authentication serivce.";
            $messageType = "danger";

            //sending the error to the distributed log
            try {
                require_once __DIR__ . "/../distributed_log.php";
                distributedLog("Login error: " . $e->getMessage());
            } catch (Throwable $e){
                error_log("Distributed logging failed: " . $e->getMessage());

            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php require(__DIR__ . "/../Partials/head.php"); ?>
    <title>Login</title>
</head>

<body>

    <?php
    require(__DIR__ . "/../Partials/Navigation.php");
    ?>

    <div class="card form-box p-4">
        <h2 class="text-center mb-4">Login</h2>

    <!-- Display PHP validation messages -->
    <?php if ($message !== ""): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="status">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- JavaScript error message -->
    <div id="error-message" role="alert"></div>


    <form onsubmit="return validate(this)" method="POST">
        <input type="hidden" name="csrf" value="<?= forumToken() ?>">

        <div class="mb-3">
            <label for="email" class="form-label">Email or Username</label>
            <input
                type="text"
                id="email"
                name="email"
                class="form-control"
                required
                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
            />
        </div>

        <div class="mb-3">
            <label for="password" class ="form-label">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                />
        </div>

        <button type="submit" class="btn btn-main w-100">Log in</button>

        </form>

        <p class="text-center mt-3 mb-0">
            Dont have an account?
            <a href="register.php">Register here</a>
         </p>

    </div>

    <script>

        function flash(message, type = "danger") {

            const errorBox = document.getElementById("error-message");

            errorBox.textContent = message;
            errorBox.className = "alert alert-" +type;
            
        }

        function validate(form) {

            let email = form.email.value.trim();
            let password = form.password.value;
            let isValid = true;

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const usernamePattern = /^[a-zA-Z0-9_-]{3,30}$/;

            // Clear previous JavaScript messages
            const errorBox = document.getElementById("error-message");
            errorBox.textContent = "";
            errorBox.className = "";

            if (email.includes("@")) {

                if (!emailPattern.test(email)) {
                    flash("Email must be a valid email address.", "danger");
                    isValid = false;
                }

            } else {

                if (!usernamePattern.test(email)) {
                    flash(
                        "Username must be 3-30 characters, numbers, underscores, or hyphens only.",
                        "danger"
                    );
                    isValid = false;
                }
            }

            if (password.length === 0) {
                flash("Password must not be empty.", "danger");
                isValid = false;
            }

            if (!isValid) {
                return false;
            }

            return true;
        }

    </script>

</body>
</html>
