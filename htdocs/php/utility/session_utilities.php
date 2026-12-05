<?php

const SESSION_TIMEOUT = 600;  // 10 minutes

// aggiungere impostazioni apache che levano override dlele impostazioni con .htaccess 

function check_https_status(){
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    if (!$isHttps) {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri  = $_SERVER['REQUEST_URI'] ?? '/';

        http_response_code(301);
        
        header('Location: https://' . $host . $uri);
        exit;
    }
}

function create_secure_header(){
    //header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header("Content-Security-Policy: script-src 'self'; frame-ancestors 'none'");
    header("X-XSS-Protection: 1; mode=block");
}

function update_last_access(){
    if(isset($_SESSION["last_access"]) && time() - $_SESSION["last_access"] > SESSION_TIMEOUT){
        clear_session();
        header("Location: ../../index.php");
        exit;
    }
    else
        $_SESSION["last_access"] = time();
}

function start_secure_session(){

    //check_https_status();

    create_secure_header();

    session_start([
        "cookie_secure"   => false,   // TODO: da cambiare, in locale usa http senza s
        "cookie_httponly" => true,   
        "use_only_cookies" => true,
        "use_strict_mode" => true, 
        "cookie_samesite"=> "strict",
    ]);

    update_last_access();
}

function clear_session(){
    session_unset();
    session_destroy();
}

?>