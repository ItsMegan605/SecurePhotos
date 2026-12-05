<?php

require_once __DIR__ . "/../class/DatabaseManager.php";
/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){

    if(!isset($_POST['email']) || !isset($_POST['password']))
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

/**
 * Creates a new user account, and then performs login.
 * 
 * @return string generic error message if user already exists or database fails, empty string otherwise.
 */
function register(){
    
    if(!isset($_POST['username']) || !isset($_POST['email']) || !isset($_POST['password']))
        return "Fields are missing";

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];

    $check = checkInput($username, $password, $email);
    if($check != "")
        return $check;

    $db = new DatabaseManager(); 
    
    $inserted = $db->insertUser($username, $password, $email);
    if($inserted == false)
        return "Registration failed";
    
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = "NORMAL";

    return "";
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
    $emailCrit ="/^[^@\s]+@[^@\s]+\.[^@\s]+$/";

    $prefix =  "The following fields are invalid: [ ";

    if(!preg_match($userCrit,$username))
        $error= $error."username ";

    if(!preg_match($passwCrit,$password))
        $error= $error."password ";

    if(!preg_match($emailCrit, $email))
        $error= $error."email ";

    if($error === ""){
        return "";
    }else
        return $prefix . $error . "]";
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