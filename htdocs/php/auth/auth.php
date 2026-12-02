<?php

require_once "php/database/DatabaseManager.php"; // ABSOLUTE

function login(){

    $db = new DatabaseManager(); 
    $result = "";
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $user = $db->getUser($username);

    if($user == null)
        return "Login failed <br>";

    $hash = $user['password'];
    if(!password_verify($_POST["password"], $hash))
        $result = "Login failed <br>";

    $_SESSION['username'] = $username;
    $_SESSION['role'] = $user['role'];

    return $result;
}


function register(){

    $db = new DatabaseManager(); 
    $result = "";
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];

    $check = checkInput($username, $password);
    if($check != ""){
        return $check;
    }
    
    $result = $db->insertUser($username, $password, $email);
    if($result == false)
        return "Registration failed <br>";
    
    $_SESSION['username'] = $username;
    $_SESSION['role'] = "NORMAL";

    return $result;
}

function checkInput($username, $password){
    $result ="";
    $UserCrit = "/^[A-Za-z0-9_]{5,18}$/";
    $PasswCrit = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/";
    if(!preg_match($UserCrit,$username))
        $result= $result."The inserted username is wrong <br>";
    if(!preg_match($PasswCrit,$password))
        $result= $result."The password insrted is wrong <br>";

    return $result;
}

function authenticate(){
    
$msg = "";
    if($_POST["TYPE"] == "Register"){
        $msg = register(); 
    }
    elseif($_POST["TYPE"] == "Login"){
        $msg = login();
    }
    else{
        $msg = "Invalid request";
    }
    

    return $msg;
}

?>