<?php

require_once __DIR__ . "/../class/LogManager.php";

function log_auth_missing_inputs($log_type){
    $log = new LogManager($log_type);
    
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
?>