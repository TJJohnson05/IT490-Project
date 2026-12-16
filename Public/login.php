<?php
//Tyler look at IT202 repo 
session_start();

if (($_SESSION["logged_in"] ?? false) !== true) {
    header("Location: login.php");
    exit;
}
require_once __DIR__ . "/../rabbitMQLib.inc";

$email = "";
$message = "";
$messageType = "";

// PHP validation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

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

            //Check login response
            if (!is_array($response) || ($response["login"] ?? null) !== true) {

                $message = "Invalid username/email or password.";
                $messageType = "danger";

            } elseif (in_array($response["2fa_enabled"] ?? null, [false, 0, "0"], true)) {

                //New session ID, session logged in, direct to dashboard
                session_regenerate_id(true);
                unset($_SESSION["profile_details"], $_SESSION["profile_csrf"]);
                $_SESSION["logged_in"] = true;
                $_SESSION["login_name"] = $email;

                //Distributed Logging implementation - Uses logging.ini
                try {
                    require_once __DIR__ . "/../distributed_log.php";
                    distributedLog("Login successful at " . date("c"));
                } catch (Throwable $e) {
                    error_log("Distributed login log failed: " . $e->getMessage());
                }

                header("Location: Dashboard.php");
                exit;

            } elseif (in_array($response["2fa_enabled"] ?? null, [true, 1, "1"], true)
                && is_string($response["2fa_token"] ?? null)
                && trim($response["2fa_token"]) !== "") {

                //temporary 2FA session
                //going to db 
                session_regenerate_id(true);

                $_SESSION = ["pending_2fa" => [
                    "name" => $email,
                    "token" => $response["2fa_token"],
                    "csrf" => bin2hex(random_bytes(32)),
                ]];

                //Distributed Logging - 2FA requested
                try {
                    require_once __DIR__ . "/../distributed_log.php";
                    distributedLog("2FA verification requested at " . date("c"));
                } catch (Throwable $e) {
                    error_log("Distributed logging failed: " . $e->getMessage());
                }

                header("Location: verify_2fa.php");
                exit;

            } else {

                $message = "Unable to start verification. Please try again.";
                $messageType = "danger";
            }

        } catch (Throwable $e) {

            error_log("RabbitMQ login error: " . $e->getMessage());
            $message = "Unable to contact the authentication service.";
            $messageType = "danger";

            // Sending the error to the distributed log
            try {
                require_once __DIR__ . "/../distributed_log.php";
                distributedLog("Login error: " . $e->getMessage());

            } catch (Throwable $e) {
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