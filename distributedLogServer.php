#!/usr/bin/php
<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

require_once('distributed_log.php');

$server = new rabbitMQServer("logging.ini","loggingServer");

function requestProcessor($request)
{
    echo "received request".PHP_EOL;
    //var_dump($request);
    if(!isset($request['type']))
    {
        return "ERROR: unsupported message type";
    }
    echo "received request".PHP_EOL;
    switch ($request["type"]) {
        case "distributed_log":
            if (!isset($request["sender"], $request["text"])) {
                return false;
            }
            echo "writing log".PHP_EOL;
            writeLog(
                $request
            );
            return true;
        default:
            return false;
    }
    return array("returnCode" => '0', 'message'=>"Server received request and processed");
}


echo "loggingServer BEGIN".PHP_EOL;
$server->process_requests('requestProcessor');
echo "loggingServer END".PHP_EOL;
exit();
?>
