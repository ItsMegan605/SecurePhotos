<?php

require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/log_utilities.php";
require_once __DIR__ . "/access_control.php";
require_once __DIR__ . "/token_utilities.php";

require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

/**
 * Authenticates the user based on the request type.
 * 
 * @return string error message if authentication fails, empty string otherwise.
 */
function authenticate(){
    
    $error = "";
    
    switch ($_POST["TYPE"]) {

        case "Login":
            $error = login();
            break;

        case "Register":
            $error = register(); 
            break;

        case "Check_OTP":
            $error = check_otp();
            break;
        
        default:
            $error = "Invalid request";
            $log = new LogManager("authentication");
            
            $log->warning('Invalid request attempt', ["request_type" => $_POST["TYPE"]]);    // LOG
            break;
    }

    return $error;
}


/**
 * Authenticates an already existing user.
 * 
 * @return string generic error message if user does not exist or database fails, empty string otherwise.
 */

function login(){
    
    $log = new LogManager("login");

    unset_all_temp_credentials();

    if(!is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "login");
        $email = is_POST_string("email") ? $_POST["email"] : "invalid";
        registerAccess($email, "INVALID_LOGIN");
        return "Fields are missing";
    }
    
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];
    
    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->warning("Invalid inputs", ['email' => $email, "password_valid" => is_valid_password($password)]);
        registerAccess($email, "INVALID_LOGIN");
        return "Invalid input fields";    
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    // da qui in poi si ritorna stringa vuota
    
    if(is_null($user)){ // qua
        $log->warning("User not found", ['email' => $email]);   // LOG
        
        $dummy_hash = '$argon2id$v=19$m=65536,t=4,p=1$c3VOczloM1BLSHBUaWNDNQ$okHyDrhVk8nwplcwc8h7LTFR5aN/aKrKux41JuHYTfg';
        password_verify($password, $dummy_hash); // timing attack prevention !!
        registerAccess($email, "LOGIN"); 
        return "";
    }
    
    $password_correct = password_verify($password, $user['password']);
    
    $ip_blocked = is_ip_blocked();
    
    if($ip_blocked)
        registerAccess($email, "DENIED");
    elseif(!$password_correct)
        registerAccess($email, "LOGIN_FAIL");

    $account_blocked = is_account_blocked($email);
    
    if($ip_blocked || !$password_correct || $account_blocked){
        if(!$password_correct)
            $log->warning("Wrong password", ['email' => $email, 'role' => $user["role"]]);   // LOG
        
        return "";
    }

    $mail = new MailManager($email);

    if(count_email_accesses($email, "OTP_MAIL") && $mail->sendOTP()){
        registerAccess($email, "OTP_MAIL");
        $_SESSION['temp_login_email'] = $user['email'];
        $_SESSION['temp_login_username'] = $user['username'];
        $_SESSION['temp_password_changed_at'] = $user['password_changed_at'];
    }

    return "";
}


function register(){

    $log = new LogManager("registration");
    
    unset_all_temp_credentials();

    if(!is_POST_string('username') || !is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "registration");
        $email = is_POST_string("email") ? $_POST["email"] : "invalid";
        registerAccess($email, "INVALID_REGISTER");
        return "Fields are missing";
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);

    $error = checkInput($username, $password, $email);
    
    if($error !== ""){
        registerAccess($email, "INVALID_REGISTER");
        return $error;
    }

    $db = new UsersDatabaseManager(); 

    $collisions = $db->getCredentialsCollisions($email, $username);
    
    if(is_null($collisions)){
        http_response_code(500);
        return "A server error occurred. Please try again later.";
    }
    
    [$usernamePresent, $emailPresent] = checkCollisions($collisions, $username, $email);

    log_collisions($log, $username, $usernamePresent, $email, $emailPresent);
    
    $mail = new MailManager($email); 
    
    $temp_password = password_hash($password, PASSWORD_ARGON2ID); // always calculate hash, to prevent timing attacks

    if(is_ip_blocked()){
        registerAccess($email, "INVALID_REGISTER");
        $error = "";
    }
    elseif($emailPresent || $usernamePresent){

        // claude dice di contare ogni tentativo
        if($emailPresent && count_email_accesses($email, "REGISER_ALERT")){
            $mail->sendAlertMail($_SERVER["REMOTE_ADDR"]); // the provided email is already present, so we send the alert mail there
            registerAccess($email, "REGISTER_ALERT");
            $error = "";
        }

        if($usernamePresent)
            $error = "Username is already present."; // username is public.
        
    }
    else{
        
        $log->info("Valid credentials", ["username" => $username, "email" => $email]);
        
        // claude dice di registrare accesso
        if(count_email_accesses($email, "REGISTER_MAIL") && $mail->sendVerificationMail()){
            registerAccess($email, "REGISTER_MAIL");
            $_SESSION['temp_reg_username'] = $username;
            $_SESSION['temp_reg_email'] = $email;
            $_SESSION['temp_reg_password'] = $temp_password;
        }else
            $error = "Registration failed";
    }

    return $error;
}


//TODO: partire da qui 
function check_otp(){

    $log = new LogManager("check_otp");
    
    if(!is_POST_string("OTP_token") || !is_valid_OTP($_POST["OTP_token"])){
        log_bad_OTP($log);
        unset_all_temp_credentials();
        return "Invalid OTP format";
    }

    $otp_present = is_OTP_present();

    if(!$otp_present || is_token_expired("OTP")){ // is_token_expired unsets the token when expired, so we save its presence beforehand
        log_invalid_OTP($log, $otp_present);
        unset_all_temp_credentials();
        return "Invalid OTP";
    }
    
    if(!controlAccess($_SESSION['temp_login_email'], "OTP")){
        unset_all_temp_credentials();
        return "Invalid OTP";
    }

    $otp_valid = tokens_are_valid("OTP", FROM_POST);

    $error = "";

    if($otp_valid){
        session_regenerate_id(true);

        $_SESSION["username"] = $_SESSION['temp_login_username'];
        $_SESSION["email"] = $_SESSION['temp_login_email'];
        $_SESSION["password_changed_at"] = $_SESSION['temp_password_changed_at'];

        log_successful_login($log);
    }else{
        registerAccess($_SESSION['temp_login_email'], "OTP");
        $log->warning("Received OTP does not match", ["temporary_email" => $_SESSION['temp_login_email']]);
        $error = "Invalid OTP";
    }

    unset_all_temp_credentials();

    return $error;
}

?>