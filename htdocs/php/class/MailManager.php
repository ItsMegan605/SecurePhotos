<?php

require_once  dirname($_SERVER['DOCUMENT_ROOT']) . '/lib/mail/autoload.php';
require_once __DIR__ . "/../class/LogManager.php";
require_once __DIR__ . "/../utility/token_utilities.php";

use PHPMailer\PHPMailer\PHPMailer;

const VERIFICATION_PAGE = "/php/info/mail_verified.php";
const RECOVERY_PAGE = "/php/pages/recover_account.php";

class MailManager{
    
    private PHPMailer $mail;
    private LogManager $log;
    private string $destAddr; 

    public function __construct($dest_mail_addr){
        $this->mail = new PHPMailer(); 
        $this->log = new LogManager("mail");
        
        $this->mail->isSMTP();
        $this->mail->Host = 'localhost'; // mailpit configuration
        $this->mail->Port = 1025;
        $this->mail->SMTPAuth = false;
        $this->mail->SMTPAutoTLS = false; 
        $this->destAddr = $dest_mail_addr;

        $this->mail->setFrom('noreply@securephotos.com', 'Secure Photos');
        $this->mail->addAddress($dest_mail_addr);
    }

    private function setSubject($subject){
        $this->mail->Subject = $subject;
    }

    private function setBody($body){
        $this->mail->Body = $body;
    }

    private function sendMail(){
        return $this->mail->send();
    }

    public function sendAlertMail($source_ip_address){  
        $this->setSubject('Account Authentication Alert');
        $this->setBody( "Beware,\n".
                        "Someone attempted to create an account on SecurePhotos using your email.\n".
                        "The request came from this address: ". $source_ip_address);
        
        $outcome = $this->sendMail();

        /* --- LOG --- */
        if($outcome)
            $this->log->info("Alert mail sent", ['to' => $this->destAddr]);
        else
            $this->log->error("Alert mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
        
        /* --- END LOG ---*/

        return $outcome;
    }

    public function notifyAdminLoginAttempt($source_ip_address){
        $this->setSubject('Account Authentication Alert');
        $this->setBody( "Beware,\n".
                        "Someone attempted to access your account on SecurePhotos.\n".
                        "The request came from this address: ". $source_ip_address);
        
        $outcome = $this->sendMail();

        /* --- LOG --- */
        if($outcome)
            $this->log->info("Admin login attempt mail sent", ['to' => $this->destAddr]);
        else
            $this->log->error("Admin login attempt mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
        /* --- END LOG --- */

        return $outcome;
    }

    // consequence of having different development setups
    private function getHttpHost(){
        $hostPattern = "/^localhost(:\d{1,5})?\z/"; // \z (non $): $ accetterebbe un \n finale
        if(preg_match($hostPattern, $_SERVER['HTTP_HOST']))
            return $_SERVER['HTTP_HOST'];
        else
            return "vm";
    }

    public function sendVerificationMail(){
        $token_name = "email";
        $token = generate_token($token_name);
        $link = "https://" . $this->getHttpHost() . VERIFICATION_PAGE . "?" . $token_name . "_token=" . $token;
        $this->setSubject('Email Verification Link');
        $this->setBody("Hello,\n".
                    "To confirm your email, follow this link:\n\n".
                    $link. "\n");
                    
        $outcome = $this->sendMail();

        if($outcome)
            $this->log->info("Verification mail sent", ['to' => $this->destAddr]);
        else{
            $this->log->error("Verification mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
            unset_token("email");
        }

        return $outcome;
    }

    /*
    public function sendWarningToAdmin($file){
        $this->setSubject('Invalid request to Admin Resource');
        $this->setBody("Hello,\n".
                        "Your Admin account has requested the following resource: ". $file."\n".
                        "The CSRF token was missing/incorrect! Are have you been victim of some attack?");
        return $this->sendMail();
    }
    */

    public function sendOTP(){
        $otp = generate_OTP_token();
        $this->setSubject('Login OTP');
        $this->setBody("Hello,\n".
                    "This is the OTP required to log in:\n\n".
                    $otp . "\n");
                    
        $outcome = $this->sendMail();

        if($outcome)
            $this->log->info("Mail containing OTP sent", ['to' => $this->destAddr]);
        else{
            $this->log->error("Mail containing OTP not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
            unset_token("OTP");
        }

        return $outcome;
    }


    public function sendRecoveryMail(){
        $token_name = "recovery";
        $token = generate_token($token_name);
        $link = "https://" . $this->getHttpHost() . RECOVERY_PAGE . "?" . $token_name . "_token=" . $token;
        $this->setSubject('Password Recovery Link');
        $this->setBody("Hello,\n".
                    "To recover your account, follow this link:\n\n".
                    $link. "\n");
                    
        $outcome = $this->sendMail();

        if($outcome)
            $this->log->info("Recovery mail sent", ['to' => $this->destAddr]);
        else{
            $this->log->error("Recovery mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
            unset_token("recovery");
        }
        return $outcome;
    }

    public function notifyPasswordChangeOutcome($changed){
        $this->setSubject('Password Change Outcome');
        $string = "The password change operation was";

        if($changed)
            $string = $string . " successful!";
        else
            $string = $string . " NOT successful! Please retry the operation.";

        $this->setBody("Hello,\n".
                    "\n".
                    $string. "\n");

        $outcome = $this->sendMail();

        /* --- LOG --- */
        if($outcome)
            $this->log->info("Password change mail sent", ['to' => $this->destAddr]);
        else
            $this->log->error("Password change mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
        /* --- END LOG --- */

        return $outcome;
    } 

    
    public function sendBlockAccountMail(){
        $this->setSubject('Account Blocked');
        $this->setBody("Your account was temporarily blocked due to a suspicious number of attempts.");
        
        $outcome = $this->sendMail();

        /* --- LOG --- */
        if($outcome)
            $this->log->info("Block account mail sent", ['to' => $this->destAddr]);
        else
            $this->log->error("Block account mail not sent", ['to' => $this->destAddr, 'error' => $this->mail->ErrorInfo]);
        /* --- END LOG --- */

        return $outcome;
    }
    
}

?>