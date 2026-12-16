<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');
// These distributed logging checks are getting beyond annoying lamo -Tyler 
// Sends a text message to be logged on fanout to all machines.
function distributedLog($text)
{
    $client = new rabbitMQClient(
        __DIR__ . "/logging.ini",
        "loggingServer"
    );
        $client->send_request([
            "type" => "distributed_log",
            "text" => $text,
            "sender" => "frontend"
        ]);
 }


function writeLog($log)
{
    //takes a message sent from the server and writes it to a file
    //$log is the full message from rabbitmq with the keys intact
    //$log['sender'] should be the sender
    //$log['text'] should be the text
    $file = "distributed_log.txt";
    $write = $log["sender"] . ": " . $log["text"] . "\n";
    file_put_contents($file, $write, FILE_APPEND | LOCK_EX);
    //wrote this using the php documentation for file_put_contents, check that if necessary -Ethelyn

}


?>
