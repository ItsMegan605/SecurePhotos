<?php

require_once __DIR__ . '/../../lib/mail/autoload.php';
require_once __DIR__ ."/../utility/token_utilities.php";

use PHPMailer\PHPMailer\PHPMailer;

const VERIFICATION_PAGE = "/php/info/mail_verified.php";
const RECOVERY_PAGE = "/php/pages/recover_account.php";

class MailManager{
    
    private PHPMailer $mail;

    public function __construct($dest_mail_addr){
        $this->mail = new PHPMailer(); 
        
        $this->mail->isSMTP();
        $this->mail->Host = 'localhost'; // mailpit configuration
        $this->mail->Port = 1025;
        $this->mail->SMTPAuth = false;
        $this->mail->SMTPAutoTLS = false; 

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
        return $this->sendMail();
    }

    public function notifyAdminLoginAttempt($source_ip_address){
        $this->setSubject('Account Authentication Alert');
        $this->setBody( "Beware,\n".
                        "Someone attempted to access your account on SecurePhotos.\n".
                        "The request came from this address: ". $source_ip_address);
        return $this->sendMail();
    }

    // consequence of having different development setups
    private function getHttpHost(){
        $hostPattern = "/^localhost(:\d{1,5})?$/";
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

        if(!$outcome)
            unset_token("email");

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

    public function sendRecoveryMail(){
        $token_name = "recovery";
        $token = generate_token($token_name);
        $link = "https://" . $this->getHttpHost() . RECOVERY_PAGE . "?" . $token_name . "_token=" . $token;
        $this->setSubject('Password Recovery Link');
        $this->setBody("Hello,\n".
                    "To recover your account, follow this link:\n\n".
                    $link. "\n");
                    
        $outcome = $this->sendMail();

        if(!$outcome)
            unset_token("recovery");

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

        return $this->sendMail();
    } 

    
    public function sendBlockAccountMail(){
        $this->setSubject('Account Blocked');
        $this->setBody("Your account was temporarily blocked due to a suspicious number of attempts.");
        
        return $this->sendMail();
    }
    
}

?>