<?php

function doMail($to, $subject, $message)
{
    echo "sending mail";
    $message = wordwrap($message, 70, "\r\n");
    $headers = 'From: metallicminiboss@gmail.com' . '\r\n' .
    'Reply-To: metallicminiboss@gmail.com' . '\r\n' .
    'X-Mailer: PHP/' . phpversion();
    if (mail($to, $subject, $message, $headers)) {
        echo "success";
    } else {
        echo "failed";
    }
}





?>
