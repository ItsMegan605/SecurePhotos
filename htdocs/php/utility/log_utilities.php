<?php

require_once __DIR__ . "/../class/LogManager.php";

function log_auth_missing_inputs(LogManager $log, $log_type){
    
    $missing_inputs = [];
    
    $fields = ["email", "password"];
    if($log_type === "registration")
        $fields[] = "username";

    foreach($fields as $field){
        if(isset($_POST[$field])){
            if(is_string($_POST[$field]))
                $missing_inputs[$field] = "valid";
            else
                $missing_inputs[$field] = "not string";
        }else
            $missing_inputs[$field] = "missing";
    }       
    
    $log->warning("Missing inputs", $missing_inputs);
}

function log_successful_login(LogManager $log){

    $user_info = [];
    $user_info['username'] = $_SESSION["username"];
    $user_info['email'] = $_SESSION["email"];
    $user_info['role'] = $_SESSION["role"];
    
    $log->info("Login successful", $user_info);
}

function log_collisions(LogManager $log, $username, $usernamePresent, $email, $emailPresent){
        
    $collisions = [];
    
    if($usernamePresent)
        $collisions["username"] = $username;

    if($usernamePresent)
        $collisions["email"] = $email;
    
    if($usernamePresent || $emailPresent)
        $log->warning("Collided inputs", $collisions);

}
?>