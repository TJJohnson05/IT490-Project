<?php
session_start();

//Only logged in users
if (($_SESSION["logged_in"] ?? false) !== true) {
    header("Location: login.php");
    exit;
}

header("Cache-Control: no-store, private");
require_once __DIR__ . "/../rabbitMQLib.inc";

$recommendations = [];
//From backend, grabbing reccomendations and plan is to have it displayed on the dashboard page rather then making a brand new page
//should give this a bit of use from what it wasn't added before. 
try {
    $client = new rabbitMQClient(
        __DIR__ . "/../testRabbitMQ.ini",
        "testServer"
    );
    //REQUEST 
    $request = [
        "type" => "get_recommendations",
        "username" => $_SESSION["login_name"]
    ];
    $response = $client->send_request($request);

    //Convert JSON response from backend into PHP array
    if (is_string($response)) {
        $response = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    }

    //Display a maximum of 5 recommendations
    if (is_array($response) && isset($response[0])) {
        $recommendations = array_slice($response, 0, 5);
    }
} catch (Throwable $e) {

    error_log("Recommendation error: " . $e->getMessage());
    //More distributed logging checks 
    try {
        require_once __DIR__ . "/../distributed_log.php";
        distributedLog("Unable to load recommendations at " . date("c"));
    } catch (Throwable $e) {
        error_log("Distributed logging failed: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php require __DIR__ . "/../Partials/Navigation.php"; ?>
    <main>
        <h2>
            Welcome,
            <?php
            echo htmlspecialchars(
                $_SESSION["login_name"] ?? "User",
                ENT_QUOTES,
                "UTF-8"
            );
            ?>!
        </h2>
        <!-- Game Recommendations -->
        <?php if (!empty($recommendations)): ?>
        <section class="recommendations">
            <h2>Recommended For You</h2>
            <p>Based on games you've rated highly.</p>
            <div class="game-grid">
                <?php foreach ($recommendations as $game): ?>
                    <?php
                    if (!is_array($game) ||
                        !isset($game["id"], $game["name"])) {
                        continue;
                    }
                    ?>
                    <div class="game-card">
                        <h3>
                            <?= htmlspecialchars($game["name"], ENT_QUOTES, "UTF-8") ?>
                        </h3>
                        <a class="details-btn"
                        href="game.php?id=<?= (int)$game["id"] ?>">
                            View Details
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
<?php endif; ?>
    </main>
</body>
</html>