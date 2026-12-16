#!/usr/bin/php
<?php
echo "test mail begin" . PHP_EOL;

$to = "tjj29@njit.edu";
$subject = "Test email from PHP." ;
$message = "This is a test email. Check it out, baby!!!!!!!";
$message = wordwrap($message, 70, "\r\n");
$headers = 'From: metallicminiboss@gmail.com' . '\r\n' .
    'Reply-To: metallicminiboss@gmail.com' . '\r\n' .
    'X-Mailer: PHP/' . phpversion();
if (mail($to, $subject, $message, $headers)) {
    echo "success";
} else {
    echo "failed";
}



?>
