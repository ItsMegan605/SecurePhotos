<?php

require_once __DIR__ . "/../class/DatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){

    if(!is_POST_string('email') || !is_POST_string('password'))
        return "Fields are missing";

    $db = new DatabaseManager(); 
    
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $user = $db->getUser($email);

    if($user == null)
        return "Login failed";

    $hash = $user['password'];
    if(!password_verify($_POST["password"], $hash))
        return "Login failed";
    
    $_SESSION['email'] = $email;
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
    if($error != "")
        return $error;

    $db = new DatabaseManager(); 

    $collisions = $db->getCredentialsCollisions($email, $username);
    
    [$usernamePresent, $emailPresent] = checkCollisions($collisions, $username, $email);
    
    $mailer = new MailManager($email); 
    
    if($emailPresent)
        $mailer->sendAlertMail("10.0.0.1"); // the provided email is already present, so we send the alert mail there
    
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

    $userCrit = "/^[A-Za-z0-9_]{5,18}$/";
    $passwCrit = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/";

    $prefix =  "The following fields are invalid: [ ";

    if(!preg_match($userCrit,$username))
        $error= $error."username ";

    if(!preg_match($passwCrit,$password))
        $error= $error."password ";


    if(!filter_var($email, FILTER_VALIDATE_EMAIL))
        $error= $error."email ";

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
        $usernameCollision = $usernameCollision || strtolower($user['username']) == $newUsernameLower;
        $emailCollision = $emailCollision || $user['email'] == $newEmail; // email is already lowercase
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
    if($_POST["TYPE"] == "Register"){
        $error = register(); 
    }
    elseif($_POST["TYPE"] == "Login"){
        $error = login();
    }
    else{
        $error = "Invalid request";
    }

    return $error;
}

?>