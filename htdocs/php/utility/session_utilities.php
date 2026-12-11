<?php

const SESSION_TIMEOUT = 10*60;  // 10 minutes

/*
function check_https_status(){
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) === '443');

    if (!$isHttps) {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $uri  = $_SERVER['REQUEST_URI'] ?? '/';

        http_response_code(301);
        
        header('Location: https://' . $host . $uri);
        exit;
    }
}

function create_secure_header(){
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header("Content-Security-Policy: script-src 'self'; frame-ancestors 'none'");
    header("X-XSS-Protection: 1; mode=block");
}
*/

function update_last_access(){
    if(isset($_SESSION["last_access"]) && time() - $_SESSION["last_access"] > SESSION_TIMEOUT){
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION["last_access"] = time();
}

function start_secure_session(){

    //check_https_status(); // server automatically redirects to https

    //create_secure_header(); // headers are set in apache config files

    session_start([
        "cookie_secure"   => true,  
        "cookie_httponly" => true,   
        "use_only_cookies" => true,
        "use_strict_mode" => true, 
        "cookie_samesite"=> "lax",  // required for mail links
    ]);

    update_last_access();
}

function clear_session(){
    session_unset();
    session_destroy();
}




?>