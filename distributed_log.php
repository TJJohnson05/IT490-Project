<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

// Sends a text message to be logged on fanout to all machines.
function distributedLog($text)
{
    $client = new rabbitMQClient(
        __DIR__ . "/logging.ini",
        "loggingServer"
    );
    $message =
        $client->send_request([
            "type" => "distributed_log",
            "text" => $text,
            "sender" => "database"
        ]);
}

function writeLog($log)
{
    //takes a message sent from the server and writes it to a file
    //$log is the full message from rabbitmq with the keys intact
    //$log['sender'] should be the sender
    //$log['text'] should be the text
    $file = "distributed_log.txt";
    date_default_timezone_set("America/New_York");
    $write = $log["sender"] . ": " . $log["text"] . " " . date("Y-m-d H:i:s") . "\n";
    file_put_contents($file, $write, FILE_APPEND | LOCK_EX);
    //wrote this using the php documentation for file_put_contents, check that if necessary -Ethelyn
}


?>
