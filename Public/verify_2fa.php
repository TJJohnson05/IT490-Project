<?php
session_start();
require_once __DIR__ . "/../rabbitMQLib.inc";

//logged in check and 2FA session check
if (($_SESSION["logged_in"] ?? false) === true) {
    header("Location: Dashboard.php");
    exit;
}
$pending = $_SESSION["pending_2fa"] ?? null;
if (!$pending) {
    header("Location: login.php");
    exit;
}

$message = "";
$messageType = "";

//PHP
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $code = is_string($_POST["code"] ?? null)
        ? trim($_POST["code"]) : "";

    //CSRF
    if (!is_string($_POST["csrf"] ?? null)
        || !hash_equals($pending["csrf"], $_POST["csrf"])) {

        $message = "Invalid request. Please try again.";
        $messageType = "danger";

    } elseif ($code === "") {

        $message = "Verification code must not be empty.";
        $messageType = "danger";

    } else {
        //RabbitMQ db conneection 
        try {
            $client = new rabbitMQClient(
                __DIR__ . "/../testRabbitMQDatabase.ini",
                "databaseServer"
            );

            //Request
            $request = [
                "type" => "2fa_login",
                "token" => $pending["token"],
                "code" => $code
            ];
            $response = $client->send_request($request);
            //2FA response
            if (is_array($response) &&
                ($response["login"] ?? false) === true) {
                session_regenerate_id(true);

                $_SESSION["logged_in"] = true;
                $_SESSION["login_name"] = $pending["name"];

                //Remove temp 2FA
                unset($_SESSION["pending_2fa"]);
                unset($_SESSION["profile_details"], $_SESSION["profile_csrf"]);

                //Distributed Logging 
                try {
                    require_once __DIR__ . "/../distributed_log.php";
                    distributedLog("2FA login successful at " . date("c"));
                } catch (Throwable $e) {
                    error_log("Distributed login log failed: " . $e->getMessage());
                }

                header("Location: Dashboard.php");
                exit;

            } else {

                $message = "Invalid or expired verification code.";
                $messageType = "danger";
                //Distributed logging bs for errors 
                //Failed 2FA
                try {
                    require_once __DIR__ . "/../distributed_log.php";
                    distributedLog("2FA verification failed at " . date("c"));
                } catch (Throwable $e) {
                    error_log("Distributed logging failed: " . $e->getMessage());
                }
            }

        } catch (Throwable $e) {

            error_log("RabbitMQ 2FA error: " . $e->getMessage());

            $message = "Unable to contact the authentication service.";
            $messageType = "danger";

            try {
                require_once __DIR__ . "/../distributed_log.php";
                distributedLog("2FA authentication service error at " . date("c"));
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
    <title>Two-Factor Authentication</title>
</head>
<body>
    <?php
    require(__DIR__ . "/../Partials/Navigation.php");
    ?>
    <div class="card form-box p-4">
        <h2 class="text-center mb-4">
            Two-Factor Authentication
        </h2>
        <!--Display PHP validation messages-->
        <?php if ($message !== ""): ?>
            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="status">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <input
                type="hidden"
                name="csrf"
                value="<?php echo htmlspecialchars($pending["csrf"]); ?>"
            />
            <div class="mb-3">

                <label for="code" class="form-label">
                    Enter the verification code sent to your email
                </label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    class="form-control"
                    autocomplete="one-time-code"
                    required
                />
            </div>
            <button type="submit" class="btn btn-main w-100">
                Verify
            </button>
        </form>
        <p class="text-center mt-3 mb-0">
            <a href="login.php">Back to Login</a>
        </p>
    </div>
</body>
</html>