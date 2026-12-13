<?php

require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/log_utilities.php";

require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/AccessDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

const MAX_EMAIL_ACCESSES = 100;
const MAX_IP_ACCESSES = 100;

/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){
    
    $log = new LogManager("login");

    if(!is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "login");
        $email = is_POST_string("email") ? $_POST["email"] : "invalid";
        registerAccess($email, "LOGIN");
        return "Fields are missing";
    }
    
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];
    
    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->info("Invalid inputs", ['email' => $email, "password_valid" => is_valid_password($password)]);
        registerAccess($email, "LOGIN");
        return "Login failed";    
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    if(is_null($user)){ // qua
        $log->info("User not found", ['email' => $email]);   // LOG
        
        $dummy_hash = '$argon2id$v=19$m=65536,t=4,p=1$c3VOczloM1BLSHBUaWNDNQ$okHyDrhVk8nwplcwc8h7LTFR5aN/aKrKux41JuHYTfg';
        password_verify($password, $dummy_hash); // timing attack prevention !!
        registerAccess($email, "LOGIN"); 
        return "Login failed";
    }

    $password_correct = password_verify($password, $user['password']);
    $access_allowed = controlAccess($email, "LOGIN");

    if(!$access_allowed || !$password_correct){

        registerAccess($email, "LOGIN");     
        
        if(!$password_correct){ // qua
            
            $log->warning("Wrong password", ['email' => $email]);   // LOG
            
            if($user["role"] === "ADMIN"){
                $log->warning("Failed login on admin account", ['email' => $email]);   // LOG

                $mailer = new MailManager($email);
                $mailer->notifyAdminLoginAttempt($_SERVER["REMOTE_ADDR"]);
            }
        }
        return "Login failed";
    }

    $_SESSION['email'] = $user['email'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['password_changed_at'] = $user['password_changed_at'];

    log_successful_login($log);

    return "";
}

function register(){
    $log = new LogManager("registration");
    
    if(!is_POST_string('username') || !is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "registration");
        $email = is_POST_string("email") ? $_POST["email"] : "invalid";
        registerAccess($email, "REGISTER");
        return "Fields are missing";
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);

    $error = checkInput($username, $password, $email);
    
    if($error !== ""){
        registerAccess($email, "REGISTER");
        return $error;
    }

    $db = new UsersDatabaseManager(); 

    $collisions = $db->getCredentialsCollisions($email, $username);
    
    if(is_null($collisions)){
        http_response_code(500);
        return "A server error occurred. Please try again later.";
    }
    
    [$usernamePresent, $emailPresent] = checkCollisions($collisions, $username, $email);

    log_collisions($log, $username, $usernamePresent, $email, $emailPresent);
    
    $mailer = new MailManager($email); 
    
    $temp_password = password_hash($password, PASSWORD_ARGON2ID); // always calculate hash, to prevent timing attacks

    $error = "";
    if($emailPresent || $usernamePresent){
        registerAccess($email, "REGISTER");

        // claude dice di contare ogni tentativo
        if($emailPresent && !is_ip_blocked()) 
            $mailer->sendAlertMail($_SERVER["REMOTE_ADDR"]); // the provided email is already present, so we send the alert mail there
        
        if($usernamePresent)
            $error = "Username is already present."; // username is public.

    }elseif(controlAccess($email, "REGISTER")){
        registerAccess($email, "REGISTER");
        
        $log->info("Valid credentials", ["username" => $username, "email" => $email]);

        // claude dice di registrare accesso
        if($mailer->sendVerificationMail()){
            $_SESSION['temp_username'] = $username;
            $_SESSION['temp_email'] = $email;
            $_SESSION['temp_password'] = $temp_password;
        }else
            $error = "Registration failed";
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

function is_ip_blocked(){
    $ip_address = $_SERVER["REMOTE_ADDR"];

    $access_db = new AccessDatabaseManager();

    $blocked_ip = $access_db->isIPBlocked($ip_address);

    return (is_null($blocked_ip) || $blocked_ip);
}


function controlAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];
    $access_db = new AccessDatabaseManager();

    $blocked_ip = $access_db->isIPBlocked($ip_address);
    $log = new LogManager("control_access");

    $allow = true;
    if(is_null($blocked_ip) || $blocked_ip){ // fail-close
        if($blocked_ip)
            $log->warning('Access attempted by blocked IP', ['access_type' => $access_type]);    // LOG
        $allow = false;
    }

    $blocked_user = $access_db->isUserBlocked($email);
        
    if(is_null($blocked_user) || $blocked_user){ // fail-close
        if($blocked_user)
            $log->warning('Access attempted on blocked account', ["email" => $email]);
        $allow = false;
    }

    return $allow;
}

function registerAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];

    $access_db = new AccessDatabaseManager();
    $log = new LogManager("register_access");

    if(!$access_db->registerAccess($email, $ip_address))
        return;
    
    $log->info('Access', ["email" => $email, 'access_type' => $access_type]);    // LOG

    if(is_string($email) && is_valid_email($email)){
        
        $email_accesses = $access_db->countEmailAccesses($email);
        
        if(!is_null($email_accesses) && $email_accesses >= MAX_EMAIL_ACCESSES){ 
            $log->warning('Too many access attempts', ["email" => $email, 'access_type' => $access_type]);   // LOG
            
            if($access_type === "LOGIN" && $access_db->blockUserAccount($email)){
                $log->warning('Blocked account', ["email" => $email]);   // LOG
                $mailer = new MailManager($email);
                $mailer->sendBlockAccountMail();
            }
        }
    }    
    
    $ip_accesses = $access_db->countIPAccesses($ip_address);

    if(!is_null($ip_accesses) && $ip_accesses >= MAX_IP_ACCESSES && $access_db->blacklistIP($ip_address))
        $log->warning('Blocked IP'); // LOG
}

?>