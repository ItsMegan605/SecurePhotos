<?php
/*
 * Richiede PHPMailer installato via Composer:
 *   composer require phpmailer/phpmailer
 */

require __DIR__ . '/mail/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'localhost';
    $mail->Port       = 1025;
    $mail->SMTPAuth   = false;
    $mail->SMTPAutoTLS = false; // Mailpit di default non richiede TLS

    $mail->setFrom('noreply@miosito.it', 'Mio Sito');
    $mail->addAddress('utente@esempio.it');

    $mail->Subject = 'Mail di prova da PHP (PHPMailer)';
    $mail->Body    = "Ciao,\nquesta è una mail di test inviata tramite Mailpit.";

    $mail->send();
    echo "Mail inviata (catturata da Mailpit). Controlla http://localhost:8025\n";
} catch (Exception $e) {
    echo "Errore nell'invio: {$mail->ErrorInfo}\n";
}

?>