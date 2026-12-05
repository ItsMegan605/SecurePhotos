<?php

require_once "php/database/DatabaseManager.php";

/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){

    $db = new DatabaseManager(); 
    
    $username = $_POST['username'] ?? "";
    $password = $_POST['password'] ?? "";
    
    $user = $db->getUser($username);

    if($user == null)
        return "Login failed <br>";

    $hash = $user['password'];
    if(!password_verify($_POST["password"], $hash))
        return "Login failed";

    $_SESSION['username'] = $username;
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    return "";
}

/**
 * Creates a new user account, and then performs login.
 * 
 * @return string generic error message if user already exists or database fails, empty string otherwise.
 */
function register(){

    $db = new DatabaseManager(); 
    
    $username = $_POST['username'] ?? "";
    $password = $_POST['password'] ?? "";
    $email = $_POST['email'] ?? "";

    $check = checkInput($username, $password, $email);
    if($check != ""){
        return $check;
    }
    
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

    if(!preg_match($userCrit,$username))
        $error= $error."The username provided is not valid <br>";

    if(!preg_match($passwCrit,$password))
        $error= $error."The password provided is not valid <br>";

    if(!preg_match($emailCrit, $email))
        $error= $error."The email provided is not valid <br>";


    return $error;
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