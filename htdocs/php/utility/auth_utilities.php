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
        log_auth_missing_inputs("login");
        return "Fields are missing";
    }
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->info("Login failed", ['email' => $email]);
        return "Login failed";    
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    if(is_null($user)){
        $log->info("User not found", ['email' => $email]);   // LOG
        return "Login failed";
    }
    
    $hash = $user['password'];
    if(!password_verify($_POST["password"], $hash)){
        $log->warning("Wrong password", ['email' => $email]);   // LOG
        if($db->isAdmin($email)){
            $log->warning("Failed login on admin account", ['email' => $email]);   // LOG
            $mailer = new MailManager($email);
            $mailer->notifyAdminLoginAttempt($_SERVER["REMOTE_ADDR"]);
        }
        return "Login failed";
}
    
    $_SESSION['email'] = $user['email'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    
    /* --- LOG --- */

    $user_info = [];
    $user_info['username'] = $_SESSION["username"];
    $user_info['email'] = $_SESSION["email"];
    $user_info['role'] = $_SESSION["role"];
    
    $log->info("Login successful", $user_info);

    /* --- END LOG --- */


    return "";
}

function register(){
    $log = new LogManager("registration");
    
    if(!is_POST_string('username') || !is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs("registration");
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
    
    $mailer = new MailManager($email); 
    
    if($emailPresent)
        $mailer->sendAlertMail($_SERVER["REMOTE_ADDR"]); // the provided email is already present, so we send the alert mail there
    $error = "";

    if($usernamePresent){
        $error = "Username is already present."; // username is public.
    }
    elseif(!$emailPresent){ // if both email and username are not present, the verification mail is sent.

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
        
    /* --- LOG --- */
    
    $log = new LogManager("check_collision");
    $collisions = [];
    
    if($usernameCollision)
        $collisions["username"] = $newUsername;

    if($emailCollision)
        $collisions["email"] = $newEmail;
    
    if($usernameCollision || $emailCollision)
        $log->warning("Collided inputs", $collisions);

    /* --- END LOG --- */

    return [$usernameCollision, $emailCollision];
}

/**
 * Authenticates the user based on the request type.
 * 
 * @return string error message if authentication fails, empty string otherwise.
 */
function authenticate(){

    $valid_email = is_POST_string("email") && is_valid_email($_POST["email"]);

    $email = ($valid_email) ? strtolower($_POST["email"]) : "invalid";
    
    $log = new LogManager("authentication");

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
        $log->warning('Invalid request attempt', ["request_type" => $_POST["TYPE"]]);    // LOG
    }

    return $error;
}


function controlAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];
    
    $access_db = new AccessDatabaseManager();
    if($email !== "invalid")
        $mailer = new MailManager($email);
    
    $log = new LogManager("control_access");

    $allow = true;
    
    $access_db->registerAccess($email, $ip_address);
    $log->info('Access', ["email" => $email, 'access_type' => $access_type]);    // LOG
    
    if($access_db->isIPBlocked($ip_address)){
        $allow = false;
        $log->warning('Access attempted by blocked IP', ['access_type' => $access_type]);    // LOG
    }
    
    if($email === "invalid"){
        $log->warning("Email not valid", ['email' => $email]);
    }
    elseif($access_db->countEmailAccesses($email) >= MAX_EMAIL_ACCESSES){
        $log->warning('Too many access attempts', ["email" => $email, 'access_type' => $access_type]);   // LOG

        if($access_type === "AUTH"){
            if($access_db->blockUserAccount($email)){
                $log->warning('Blocked account', ["email" => $email]);   // LOG
                $mailer->sendBlockAccountMail();
            }
        }
        $allow = false;
    }

    if($access_db->countIPAccesses($ip_address) >= MAX_IP_ACCESSES){
        $access_db->blacklistIP($ip_address);
        $allow = false;
        $log->warning('Blocked IP'); // LOG
    }
    return $allow;
}

?>