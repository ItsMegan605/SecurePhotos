<?php 

require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/log_utilities.php";

require_once __DIR__ . "/../class/AccessDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

const MAX_EMAIL_ACCESSES = 100;
const MAX_IP_ACCESSES = 100;

const MAX_RECOVERY_MAILS = 10;
const MAX_OTP_MAILS = 10;
const MAX_REGISTRATION_MAILS = 10;
const MAX_ALERT_MAILS = 10;


/**
 *  Applies regex patterns to the input fields.
 * 
 * @return string error message if validation fails, empty string otherwise.
 */
function checkInput($username, $password, $email){
    
    $log = new LogManager("check_input");
    $error ="";
    $prefix =  "The following fields are invalid: [ ";
    
    $invalid_inputs = [];

    if(!is_valid_username($username)){
        $error= $error . "username ";  
        $invalid_inputs["username"] = $username;    
    }

    if(!is_valid_password($password) || password_contains_identifier($password, $username, $email)){
        $error= $error . "password ";
        $invalid_inputs["password"] = "invalid";
    }

    if(!is_valid_email($email)){
        $error= $error . "email ";
        $invalid_inputs["email"] = $email;
    }

    if($error === ""){
        return "";
    }else{
        $log->warning("Invalid inputs", $invalid_inputs);    // LOG
        return $prefix . $error . "]";
    }
}

function checkCollisions($presentUsers, $newUsername, $newEmail){

    $newUsernameLower = strtolower($newUsername);
    
    $usernameCollision = false;
    $emailCollision = false;
    foreach ($presentUsers as $user) {
        $usernameCollision = $usernameCollision || strtolower($user['username']) === $newUsernameLower;
        $emailCollision = $emailCollision || $user['email'] === $newEmail; // email is already lowercase
    }
        
    return [$usernameCollision, $emailCollision];
}

function count_email_accesses($email, $access_type){

    $access_db = new AccessDatabaseManager();
    $mail_sent = $access_db->countEmailAccesses($email, $access_type);
    
    if(is_null($mail_sent))
        return false; 

    switch($access_type){
        case 'REGISTER_MAIL':
            $mail_limit = MAX_REGISTRATION_MAILS;
            break;
        case 'REGISTER_ALERT':
            $mail_limit = MAX_ALERT_MAILS;
            break;
        case 'OTP_MAIL':
            $mail_limit = MAX_OTP_MAILS;
            break;
        case 'RECOVERY':
            $mail_limit = MAX_RECOVERY_MAILS;
            break;
        default:
            $mail_limit = 0;
            break;
    }

    return $mail_sent < $mail_limit;

}

//mi dice se l'utente è bloccato
function is_account_blocked($email){
    
    $log = new LogManager("account_blocked_check");
    $access_db = new AccessDatabaseManager();
    
    $login_accesses = $access_db->countEmailAccesses($email, 'LOGIN'); 

    if(!is_null($login_accesses) && $login_accesses >= MAX_EMAIL_ACCESSES){ 
        
        $log->warning('Too many access attempts', ["email" => $email, 'access_type' => 'LOGIN']);   // LOG
        $account_blocked = $access_db->isUserBlocked($email);

        if($access_db->blockUserAccount($email)){
            if(!$account_blocked){
                $log->warning('Blocked account', ["email" => $email]);   // LOG
                $mailer = new MailManager($email);
                $mailer->sendBlockAccountMail();
            }else{ // account was already blocked
                $log->warning('Renewed block on account', ["email" => $email]);   // LOG
            }
        }
        
        $account_blocked = true;
    }
    else{
        $account_blocked = $access_db->isUserBlocked($email);
        
        if(!is_null($account_blocked) && $account_blocked)
            $log->warning('Access attempted by blocked account', ['email' => $email]);    // LOG

    }
        
    return (is_null($account_blocked) || $account_blocked);
}

//controllo blocco ip
function is_ip_blocked(){
    $ip_address = $_SERVER["REMOTE_ADDR"];

    $log = new LogManager("ip_address_check");
    $access_db = new AccessDatabaseManager();

    $ip_accesses = $access_db->countIPAccesses($ip_address);

    if(!is_null($ip_accesses) && $ip_accesses >= MAX_IP_ACCESSES){
        $blocked_ip = true;
        if($access_db->blacklistIP($ip_address))
            $log->warning('Blocked IP'); // LOG
    }
    else{
        $blocked_ip = $access_db->isIPBlocked($ip_address);
        if(!is_null($blocked_ip) && $blocked_ip)
            $log->warning('Access attempted by blocked IP');    // LOG
    }
        
    return (is_null($blocked_ip) || $blocked_ip);
}


function registerAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];

    $access_db = new AccessDatabaseManager();
    $log = new LogManager("register_access");

    if(!$access_db->registerAccess($email, $ip_address, $access_type))
        return;
    
    $log->info('Access', ["email" => $email, 'access_type' => $access_type]);    // LOG
}


function checkBlockAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];
    $blocking_accesses = ["LOGIN", "OTP"];

    $access_db = new AccessDatabaseManager();
    $log = new LogManager("check_block_access");
    
    $log->info('Checking Access', ["email" => $email, 'access_type' => $access_type]);    // LOG

    if(is_string($email) && is_valid_email($email)){
        
        $email_accesses = $access_db->countEmailAccesses($email, $access_type);
        
        if(!is_null($email_accesses) && $email_accesses >= MAX_EMAIL_ACCESSES){ 
            $log->warning('Too many access attempts', ["email" => $email, 'access_type' => $access_type]);   // LOG
            
            $account_blocked = is_account_blocked($email);

            if(in_array($access_type, $blocking_accesses) && $access_db->blockUserAccount($email)){
                if(!$account_blocked){
                    $log->warning('Blocked account', ["email" => $email]);   // LOG
                    $mailer = new MailManager($email);
                    $mailer->sendBlockAccountMail();
                }else{ // account was already blocked
                    $log->warning('Renewed block on account', ["email" => $email]);   // LOG
                }
            }
        }
    }    
    
    $ip_accesses = $access_db->countIPAccesses($ip_address);

    if(!is_null($ip_accesses) && $ip_accesses >= MAX_IP_ACCESSES && $access_db->blacklistIP($ip_address))
        $log->warning('Blocked IP'); // LOG
    
}

?>