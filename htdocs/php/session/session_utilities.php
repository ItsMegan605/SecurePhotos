<?php

const SESSION_TIMEOUT = 600;  // 10 minutes

function start_secure_session(){

    session_start([
        "cookie_secure"   => false,   // TODO: da cambiare, in locale usa http senza s
        "cookie_httponly" => true,   
        "use_only_cookies" => true,
        "use_strict_mode" => true, 
        "cookie_samesite"=> "strict",
    ]);

    if(isset($_SESSION["last_access"]) && time() - $_SESSION["last_access"] > SESSION_TIMEOUT){
        clear_session();
        header("Location: ../../index.php"); // ABSOLUTE 
        exit;
    }
    else
        $_SESSION["last_access"] = time();
}

function clear_session(){
    session_unset();
    session_destroy();
}


?>