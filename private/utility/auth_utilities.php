<?php

require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/log_utilities.php";
require_once __DIR__ . "/access_control.php";
require_once __DIR__ . "/token_utilities.php";

$class_folder = __DIR__ . "/../class";

require_once $class_folder . "/UsersDatabaseManager.php";
require_once $class_folder . "/MailManager.php";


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
            
            $log->warning('Invalid request attempt', ["request_type" => $_POST["TYPE"]]);
            break;
    }

    return $error;
}


function login(){
    
    $log = new LogManager("login");

    unset_all_temp_credentials(); //if previous trials are present
    
    if(!is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "login");

        $email = (is_POST_string('email') && is_valid_email($_POST["email"])) ? $_POST["email"] : "invalid";
        register_access($email, "LOGIN_FAIL");

        return "Fields are missing or invalid";
    }
    
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];

    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->warning("Invalid inputs", ['email' => $email, "password_valid" => is_valid_password($password)]);
        
        $email = (is_valid_email($email)) ? $_POST["email"] : "invalid";
        register_access($email, "LOGIN_FAIL");
        
        return "Invalid input fields";    
    }
    
    if(is_ip_blocked()){
        register_access($email, "DENIED");
        return "";
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    if(!$user){ // if user is null (db error) or false (not found)
        if($user === false)
            $log->warning("User not found", ['email' => $email]);  

        $dummy_hash = '$argon2id$v=19$m=65536,t=4,p=1$c3VOczloM1BLSHBUaWNDNQ$okHyDrhVk8nwplcwc8h7LTFR5aN/aKrKux41JuHYTfg';
        password_verify($password, $dummy_hash); // timing attack prevention 
        
        register_access($email, "LOGIN_FAIL");

        if(is_null($user)){
            http_response_code(500);
            return "A server error occurred. Please try again later.";
        }

        return ""; 
    }

    $password_correct = password_verify($password, $user['password']);

    if(!$password_correct || is_account_blocked($email)){
        register_access($email, "LOGIN_FAIL");
        if(!$password_correct)
            $log->warning("Wrong password", ['email' => $email, 'role' => $user["role"]]);   
        
        return "";
    }

    $mail = new MailManager($email);

    if(can_send_email($email, "OTP_MAIL") && $mail->sendOTP()){
        register_access($email, "OTP_MAIL");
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

        $email = (is_POST_string('email') && is_valid_email($_POST["email"])) ? $_POST["email"] : "invalid";
        register_access($email, "INVALID_REGISTER");
        
        return "Fields are missing or invalid";
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);

    $error = check_registration_inputs($username, $password, $email);
    
    if($error !== ""){
        $email = (is_POST_string('email') && is_valid_email($email)) ? $_POST["email"] : "invalid";
        register_access($email, "INVALID_REGISTER");
        return $error;
    }

    if(is_ip_blocked()){
        register_access($email, "INVALID_REGISTER");
        return "";
    }

    $db = new UsersDatabaseManager(); 

    $collisions = $db->getCredentialsCollisions($email, $username);
    
    if(is_null($collisions)){
        http_response_code(500);
        return "A server error occurred. Please try again later.";
    }
    
    [$usernamePresent, $emailPresent] = check_collisions($collisions, $username, $email);

    log_collisions($log, $username, $usernamePresent, $email, $emailPresent);
    
    $mail = new MailManager($email); 
    
    $temp_password = password_hash($password, PASSWORD_ARGON2ID); // timing attack prevention

    $error = ""; // no error from here (except username collision)

    if($emailPresent || $usernamePresent){

        if($emailPresent && can_send_email($email, "REGISTER_ALERT")){
            if($mail->sendAlertMail($_SERVER["REMOTE_ADDR"])) // the provided email is already present, so we send the alert mail there
                register_access($email, "REGISTER_ALERT");
        }

        if($usernamePresent)
            $error = "Username is already present."; // username is public.
        
        register_access($email, "INVALID_REGISTER"); 
    }
    else{
        
        $log->info("Valid credentials", ["username" => $username, "email" => $email]);
        
        if(can_send_email($email, "REGISTER_MAIL") && $mail->sendVerificationMail()){
            register_access($email, "REGISTER_MAIL");
            $_SESSION['temp_reg_username'] = $username;
            $_SESSION['temp_reg_email'] = $email;
            $_SESSION['temp_reg_password'] = $temp_password;
        }else
            $log->warning("Registration failed", ["username" => $username, "email" => $email]);
        
    }

    return $error;
}

function check_otp(){

    $log = new LogManager("check_otp");

    $email = (isset($_SESSION['temp_login_email'])) ? $_SESSION['temp_login_email'] : "invalid";
    
    if(!is_POST_string("OTP_token") || !is_valid_OTP($_POST["OTP_token"])){
        register_access($email, "OTP_FAIL");
        log_bad_OTP($log);
        unset_all_temp_credentials();
        return "Invalid OTP format";
    }

    $otp_present = is_OTP_present(); // is_token_expired unsets the token when expired, so we save its presence beforehand

    if(!$otp_present || is_token_expired("OTP")){
        register_access($email, "OTP_FAIL");
        log_invalid_OTP($log, $otp_present);
        unset_all_temp_credentials();
        return "Invalid OTP";
    }
    
    // if all checks are passed, $email = $_SESSION['temp_login_email']

    $otp_valid = tokens_are_valid("OTP", FROM_POST);
    $account_blocked = is_account_blocked($email);
    $ip_blocked = is_ip_blocked();

    $error = "";

    if($otp_valid && !$account_blocked && !$ip_blocked){

        $_SESSION["email"] = $_SESSION['temp_login_email'];
        $_SESSION["username"] = $_SESSION['temp_login_username'];
        $_SESSION["password_changed_at"] = $_SESSION['temp_password_changed_at'];

        log_successful_login($log);
    }else{

        if($ip_blocked)
            register_access($email, "DENIED"); // this attempt does not block the account any further
        else 
            register_access($email, "OTP_FAIL");

        log_failed_OTP_attempt($log, $otp_valid, $account_blocked, $ip_blocked, $email);

        $error = "Invalid OTP";
    }

    unset_all_temp_credentials();

    return $error;
}

?>