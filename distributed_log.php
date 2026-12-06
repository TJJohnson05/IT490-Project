<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

// Sends a text message to be logged on fanout to all machines.
function distributedLog($text)
{
    $client = new rabbitMQClient(
        __DIR__ . "/../distributedLog.ini",
        "distributedLog"
    );
    $message = {
        $client->send_request([
            "type" => "distributed_log",
            "text" => $text,
            "sender" => "database"
        ]);
    }
}


?>
