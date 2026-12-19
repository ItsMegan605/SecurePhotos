<?php 

require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/log_utilities.php";

require_once __DIR__ . "/../class/AccessDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

const MAX_EMAIL_ACCESSES = 100;
const MAX_IP_ACCESSES = 100;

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

function is_account_blocked($email){

    $access_db = new AccessDatabaseManager();

    $blocked_user = $access_db->isUserBlocked($email);

    return (is_null($blocked_user) || $blocked_user);
}

function is_ip_blocked(){
    $ip_address = $_SERVER["REMOTE_ADDR"];

    $access_db = new AccessDatabaseManager();

    $blocked_ip = $access_db->isIPBlocked($ip_address);

    return (is_null($blocked_ip) || $blocked_ip);
}


function controlAccess($email, $access_type){

    $access_db = new AccessDatabaseManager();
    $log = new LogManager("control_access");
    
    $allow = true;

    $ip_address = $_SERVER["REMOTE_ADDR"];
    $blocked_ip = $access_db->isIPBlocked($ip_address);

    if(is_null($blocked_ip) || $blocked_ip){ // fail-close
        $allow = false;
        if($blocked_ip)
            $log->warning('Access attempted by blocked IP', ['access_type' => $access_type]);    // LOG
    }
    
    $account_blocked = $access_db->isUserBlocked($email);

    if(is_null($account_blocked) || $account_blocked){ // fail-close
        $allow = false;
        if($account_blocked)
            $log->warning('Access attempted by blocked account', ['access_type' => $access_type, 'email' => $email]);    // LOG
    }

    return $allow;
}

function registerAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];
    $blocking_accesses = ["LOGIN", "OTP"];

    $access_db = new AccessDatabaseManager();
    $log = new LogManager("register_access");

    if(!$access_db->registerAccess($email, $ip_address))
        return;
    
    $log->info('Access', ["email" => $email, 'access_type' => $access_type]);    // LOG

    if(is_string($email) && is_valid_email($email)){
        
        $email_accesses = $access_db->countEmailAccesses($email);
        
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