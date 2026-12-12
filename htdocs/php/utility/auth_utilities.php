<?php

require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/log_utilities.php";

require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/AccessDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";



const MAX_EMAIL_ACCESSES = 50;
const MAX_IP_ACCESSES = 50;

/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){
    
    $log = new LogManager("login");

    if(!is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "login");
        return "Fields are missing";
    }
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->info("Invalid inputs", ['email' => $email]);
        return "Login failed";    
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    if(is_null($user)){
        $log->info("User not found", ['email' => $email]);   // LOG
        return "Login failed";
    }
    
    if(!password_verify($password, $user['password'])){
        
        $log->warning("Wrong password", ['email' => $email]);   // LOG
        
        if($user["role"] === "ADMIN"){
            $log->warning("Failed login on admin account", ['email' => $email]);   // LOG

            $mailer = new MailManager($email);
            $mailer->notifyAdminLoginAttempt($_SERVER["REMOTE_ADDR"]);
        }

        return "Login failed";
    }
    
    $_SESSION['email'] = $user['email'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    log_successful_login($log);

    return "";
}

function register(){
    $log = new LogManager("registration");
    
    if(!is_POST_string('username') || !is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "registration");
        return "Fields are missing";
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);

    $error = checkInput($username, $password, $email);
    if($error !== "")
        return $error;

    $db = new UsersDatabaseManager(); 

    $collisions = $db->getCredentialsCollisions($email, $username);
    
    [$usernamePresent, $emailPresent] = checkCollisions($collisions, $username, $email);

    log_collisions($log, $username, $usernamePresent, $email, $emailPresent);
    
    $mailer = new MailManager($email); 
    
    if($emailPresent)
        $mailer->sendAlertMail($_SERVER["REMOTE_ADDR"]); // the provided email is already present, so we send the alert mail there
    $error = "";

    if($usernamePresent)
        $error = "Username is already present."; // username is public.
    elseif(!$emailPresent){ // if both email and username are not present, the verification mail is sent.

        $log->info("Valid credentials", ["username" => $username, "email" => $email]);

        if($mailer->sendVerificationMail()){
            $_SESSION['temp_username'] = $username;
            $_SESSION['temp_email'] = $email;
            $_SESSION['temp_password'] = password_hash($password, PASSWORD_ARGON2ID);
        }else{
            $error = "Registration failed";
        }
    }
    return $error;
}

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

    if(!is_valid_password($password)){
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

/**
 * Authenticates the user based on the request type.
 * 
 * @return string error message if authentication fails, empty string otherwise.
 */
function authenticate(){

    $email = (is_POST_string("email")) ? strtolower($_POST["email"]) : "not_string";

    if(!controlAccess($email, "AUTH")){
        return "Locked out"; // DA CAMBIARE
    }
    
    $error = "";
    
    if($_POST["TYPE"] === "Register"){
        $error = register(); 
    }
    elseif($_POST["TYPE"] === "Login"){
        $error = login();
    }
    else{
        $error = "Invalid request";
        $log = new LogManager("authentication");
        $log->warning('Invalid request attempt', ["request_type" => $_POST["TYPE"]]);    // LOG
    }

    return $error;
}


function controlAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];
    
    $access_db = new AccessDatabaseManager();
    if(is_valid_email($email))
        $mailer = new MailManager($email);
    
    $log = new LogManager("control_access");

    $allow = true;
    
    if(!$access_db->registerAccess($email, $ip_address)){
        $log->error("Access not registered", ["email" => $email]);  // LOG
        return false;
    }
    $log->info('Access', ["email" => $email, 'access_type' => $access_type]);    // LOG

    $blocked_ip = $access_db->isIPBlocked($ip_address);

    if($blocked_ip === null){
        $log->error('isIPBlocked query failed');
        return false;
    }
    elseif($blocked_ip === false){
        $allow = false;
        $log->warning('Access attempted by blocked IP', ['access_type' => $access_type]);    // LOG
    }
    
    if(!is_valid_email($email)){
        $log->warning("Email not valid", ['email' => $email]);
    }else{
        
        $user_blocked = $access_db->isUserBlocked($email);
        
        if($user_blocked === null){
            $log->error("isUserBlocked query failed", ["email" => $email]);
            return false;                                  
        }

        if($user_blocked){
            $log->warning('Access attempted on blocked account', ["email" => $email]);
            $allow = false;
        }

        if($access_db->countEmailAccesses($email) >= MAX_EMAIL_ACCESSES){
        $log->warning('Too many access attempts', ["email" => $email, 'access_type' => $access_type]);   // LOG

        if($access_type === "AUTH"){
            if($access_db->blockUserAccount($email)){
                $log->warning('Blocked account', ["email" => $email]);   // LOG
                $mailer->sendBlockAccountMail();
            }
        }
        $allow = false;
        
        }
    }
    
    if($access_db->countIPAccesses($ip_address) >= MAX_IP_ACCESSES){
        $allow = false;
        if($access_db->blacklistIP($ip_address))
            $log->warning('Blocked IP'); // LOG
    }
    return $allow;
}




?>