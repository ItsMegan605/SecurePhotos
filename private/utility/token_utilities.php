<?php
require_once __DIR__ . "/validity_checks.php";

const OTP_LENGTH = 6;
const TOKEN_DURATION = 300;
const FROM_GET = 0;
const FROM_POST = 1;

// csrf tokens
function generate_csrf_token(){
    $_SESSION['anti_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['anti_csrf_token'];
}

function csrf_tokens_are_present(){
    return isset($_SESSION['anti_csrf_token']) && is_POST_string('anti_csrf_token');
}

function csrf_tokens_are_equal(){
    return hash_equals($_SESSION['anti_csrf_token'], $_POST["anti_csrf_token"]);
}

function csrf_tokens_are_valid(){
    return csrf_tokens_are_present() && csrf_tokens_are_equal();
}

function unset_csrf_token(){
    unset($_SESSION['anti_csrf_token']);
}


// verification token
function generate_token($tag, $byte_size = 32){
    $_SESSION[$tag . '_token'] = bin2hex(random_bytes($byte_size));
    $_SESSION[$tag . '_token_ts'] = time();
    return $_SESSION[$tag . '_token'];
}

function tokens_are_present($tag, $source = FROM_GET){
    $valid = ($source === FROM_GET) ? is_GET_string($tag . '_token') : is_POST_string($tag . '_token');
    return isset($_SESSION[$tag . '_token']) && $valid;    
}

function tokens_are_equal($tag, $source = FROM_GET){
    $array = ($source === FROM_GET) ? $_GET : $_POST;
    return hash_equals($_SESSION[$tag . '_token'], $array[$tag . '_token']);
}
    
function is_token_expired($tag, $duration = TOKEN_DURATION){
    $timestamp_present = isset($_SESSION[$tag . '_token_ts']);

    if($timestamp_present){
        if(time() - $_SESSION[$tag . '_token_ts'] < $duration)
            return false;
        else{
            unset_token($tag);
            return true;
        }
    }
    
    return true;
}

function tokens_are_valid($tag, $source = FROM_GET, $duration = TOKEN_DURATION){
    return !is_token_expired($tag, $duration) && tokens_are_present($tag, $source) && tokens_are_equal($tag, $source);
}

function unset_token($tag){
    unset($_SESSION[$tag . '_token']);
    unset($_SESSION[$tag . '_token_ts']);
}

function unset_all_recovery_tokens(){
    unset($_SESSION["recovery_email"]);
    unset($_SESSION["recovery_username"]);
    unset_token("recovery");
    unset_token("change_password");
}

// OTP tokens
function generate_OTP_token(){
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $max = strlen($alphabet) - 1;

    $otp = '';
    for ($i = 0; $i < OTP_LENGTH; $i++) {
        $otp .= $alphabet[random_int(0, $max)];
    }

    $_SESSION['OTP_token'] = $otp;
    $_SESSION['OTP_token_ts'] = time();

    return $otp;
}

function is_OTP_present(){
    return isset($_SESSION["OTP_token"]);
}

// auth
function unset_all_temp_credentials(){

    // registration
    unset($_SESSION["temp_reg_username"]);
    unset($_SESSION["temp_reg_email"]);
    unset($_SESSION["temp_reg_password"]);
    unset_token("email");

    // login
    unset($_SESSION["temp_login_username"]);
    unset($_SESSION["temp_login_email"]);
    unset($_SESSION["temp_password_changed_at"]);
    unset_token("OTP");
}

?>