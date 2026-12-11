<?php

require_once __DIR__ . "/validity_checks.php";

require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/AccessDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";
require_once __DIR__ . "/../class/LogManager.php";


const MAX_EMAIL_ACCESSES = 50;
const MAX_IP_ACCESSES = 50;

/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){

    //$log = new LogManager("Login");

    if(!is_POST_string('email') || !is_POST_string('password'))
        return "Fields are missing";
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if(!is_valid_email($email) || !is_valid_password($password))
        return "Login failed";    
    
    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    if(is_null($user))
        return "Login failed";

    $hash = $user['password'];
    if(!password_verify($_POST["password"], $hash)){
        if($db->isAdmin($email)){
            $mailer = new MailManager($email);
            $mailer->notifyAdminLoginAttempt($_SERVER["REMOTE_ADDR"]);
        }
        return "Login failed";
    }
    
    $_SESSION['email'] = $user['email'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    return "";
}

function register(){
    
    if(!is_POST_string('username') || !is_POST_string('email') || !is_POST_string('password'))
        return "Fields are missing";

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
    }elseif(!$emailPresent){ // if both email and username are not present, the verification mail is sent.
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
    $error ="";

    $prefix =  "The following fields are invalid: [ ";

    if(!is_valid_username($username))
        $error= $error . "username ";

    if(!is_valid_password($password))
        $error= $error . "password ";

    if(!is_valid_email($email))
        $error= $error . "email ";

    if($error === ""){
        return "";
    }else
        return $prefix . $error . "]";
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

    if(!controlAccess($_POST["email"], "AUTH")){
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
    }

    return $error;
}


function controlAccess($email, $access_type){

    $ip_address = $_SERVER["REMOTE_ADDR"];

    $access_db = new AccessDatabaseManager();
    $mailer = new MailManager($email);

    $allow = true;
    
    $access_db->registerAccess($email, $ip_address);
    
    if($access_db->isIPBlocked($ip_address)){
        $allow = false;
    }
        
    if($access_db->countEmailAccesses($email) >= MAX_EMAIL_ACCESSES){
        if($access_type === "AUTH"){
            $access_db->blockUserAccount($email);
            $mailer->sendBlockAccountMail();
        }
        $allow = false;
    }

    if($access_db->countIPAccesses($ip_address) >= MAX_IP_ACCESSES){
        $access_db->blacklistIP($ip_address);
        $allow = false;
    }

    return $allow;
}

?>