<?php
require_once __DIR__ . "/validity_checks.php";
// csrf tokens
function generate_csrf_token(){
    $_SESSION['anti_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['anti_csrf_token'];
}

function csrf_tokens_are_present(){
    return isset($_SESSION['anti_csrf_token']) && is_POST_string('anti_csrf_token');
}

function csrf_tokens_are_equals(){
    return hash_equals($_SESSION['anti_csrf_token'], $_POST["anti_csrf_token"]);
}

function unset_csrf_token(){
    unset($_SESSION['anti_csrf_token']);
}


// verification token
function generate_verification_token($tag){
    $_SESSION[$tag . '_token'] = bin2hex(random_bytes(32));
    return $_SESSION[$tag . '_token'];
}


function verification_tokens_are_present($tag){
    return isset($_SESSION[$tag . '_token']) && is_GET_string($tag . '_token');    
}

function verification_tokens_are_equals($tag){
    return hash_equals($_SESSION[$tag . '_token'], $_GET[$tag . '_token']);
}
        
function unset_verification_token($tag){
    unset($_SESSION[$tag . '_token']);
}

?>
