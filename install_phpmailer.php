<?php
// Download PHPMailer manually if composer doesn't work
if (!file_exists('vendor/autoload.php')) {
    echo 'Please run: composer install in the project directory<br>';
    echo 'Or download PHPMailer from: https://github.com/PHPMailer/PHPMailer/releases<br>';
    echo 'Extract to vendor/phpmailer/phpmailer directory<br>';
    exit;
}

require 'vendor/autoload.php';
echo 'PHPMailer is ready!';
?>
