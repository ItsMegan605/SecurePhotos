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
    
    //controllo campi mancanti
    if(!is_POST_string('email') || !is_POST_string('password')){
        log_auth_missing_inputs($log, "login");

        $email = (is_POST_string('email') && is_valid_email($_POST["email"])) ? $_POST["email"] : "invalid";
        registerAccess($email, "LOGIN_FAIL");

        return "Fields are missing";
    }
    
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];
    //controllo campi invalidi 
    if(!is_valid_email($email) || !is_valid_password($password)){
        $log->warning("Invalid inputs", ['email' => $email, "password_valid" => is_valid_password($password)]);
        
        $email = (is_valid_email($email)) ? $_POST["email"] : "invalid";
        registerAccess($email, "LOGIN_FAIL");
        
        return "Invalid input fields";    
    }

    $db = new UsersDatabaseManager(); 
    
    $user = $db->getUser($email);

    // da qui in poi si ritorna stringa vuota
    //controllo user
    if(!$user){ // if user is null (db error) or false (not found)
        if($user === false)
            $log->warning("User not found", ['email' => $email]);   // LOG
        // getUser logs its own error

        $dummy_hash = '$argon2id$v=19$m=65536,t=4,p=1$c3VOczloM1BLSHBUaWNDNQ$okHyDrhVk8nwplcwc8h7LTFR5aN/aKrKux41JuHYTfg';
        password_verify($password, $dummy_hash); // timing attack prevention !!
        registerAccess($email, "LOGIN_FAIL"); //account inestitente o credenziali errate
        //conteggio ip e basta 

        if(is_null($user)){
            http_response_code(500);
            return "A server error occurred. Please try again later.";
        }

        return "";  // user does not exist
    }
    //password
    $password_correct = password_verify($password, $user['password']);
    //controllo ip bloccato, ma perche lo guardiamo ora e non prima? che ci importa se attaccante sa di essere blocc?
    $ip_blocked = is_ip_blocked(); //non si guarda la finestra
    
    if($ip_blocked)
        registerAccess($email, "DENIED");
    elseif(!$password_correct){
        registerAccess($email, "LOGIN_FAIL"); //account esiste ma sbaglio psw
        $ip_blocked = is_ip_blocked();   // this attempt is counted for the ip block
    }

    //controllo account bloccato 
    $account_blocked = is_account_blocked($email);
    
    if($ip_blocked || !$password_correct || $account_blocked){
        if(!$password_correct)
            $log->warning("Wrong password", ['email' => $email, 'role' => $user["role"]]);   // LOG
        
        return "";
    }

    $mail = new MailManager($email);

    if(can_send_email($email, "OTP_MAIL") && $mail->sendOTP()){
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

        $email = (is_POST_string('email') && is_valid_email($_POST["email"])) ? $_POST["email"] : "invalid";
        registerAccess($email, "INVALID_REGISTER");
        
        return "Fields are missing";
    }

    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);

    $error = checkInput($username, $password, $email);
    
    if($error !== ""){
        $email = (is_POST_string('email') && is_valid_email($email)) ? $_POST["email"] : "invalid";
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

        if($emailPresent && can_send_email($email, "REGISTER_ALERT")){
            if($mail->sendAlertMail($_SERVER["REMOTE_ADDR"])) // the provided email is already present, so we send the alert mail there
                registerAccess($email, "REGISTER_ALERT");
            $error = "";
        }

        if($usernamePresent)
            $error = "Username is already present."; // username is public.
        
        registerAccess($email, "INVALID_REGISTER"); 
    }
    else{
        
        $log->info("Valid credentials", ["username" => $username, "email" => $email]);
        
        if(can_send_email($email, "REGISTER_MAIL") && $mail->sendVerificationMail()){
            registerAccess($email, "REGISTER_MAIL");
            $_SESSION['temp_reg_username'] = $username;
            $_SESSION['temp_reg_email'] = $email;
            $_SESSION['temp_reg_password'] = $temp_password;
        }else{
            $error = "Registration failed";
            $log->warning("Registration failed", ["username" => $username, "email" => $email]);
        }
    }

    return $error;
}

function check_otp(){

    $log = new LogManager("check_otp");

    $email = (isset($_SESSION['temp_login_email'])) ? $_SESSION['temp_login_email'] : "invalid";
    
    if(!is_POST_string("OTP_token") || !is_valid_OTP($_POST["OTP_token"])){
        registerAccess($email, "OTP_FAIL");
        log_bad_OTP($log);
        unset_all_temp_credentials();
        return "Invalid OTP format";
    }

    $otp_present = is_OTP_present();

    if(!$otp_present || is_token_expired("OTP")){ // is_token_expired unsets the token when expired, so we save its presence beforehand
        registerAccess($email, "OTP_FAIL");
        log_invalid_OTP($log, $otp_present);
        unset_all_temp_credentials();
        return "Invalid OTP";
    }
    
    // if all checks are passed, $email = $_SESSION['temp_login_email']
    
    //il controllo si fa prima, non ha senso guardarlo ora
//    if(!can_send_email($email, "OTP_MAIL")){
//        unset_all_temp_credentials();
//        return "Invalid OTP";
//    }

    $otp_valid = tokens_are_valid("OTP", FROM_POST);
    $account_blocked = is_account_blocked($email);
    $ip_blocked = is_ip_blocked();

    $error = "";

    if($otp_valid && !$account_blocked && !$ip_blocked){
        session_regenerate_id(true);

        $_SESSION["email"] = $_SESSION['temp_login_email'];
        $_SESSION["username"] = $_SESSION['temp_login_username'];
        $_SESSION["password_changed_at"] = $_SESSION['temp_password_changed_at'];

        log_successful_login($log);
    }else{

        if($ip_blocked)
            registerAccess($email, "DENIED"); // this attempt does not block the account any further
        else 
            registerAccess($email, "OTP_FAIL");
        
        // fare funzione log

        if(!$otp_valid)
            $log->warning("Received OTP does not match", ["temporary_email" => $email]);
        
        if($account_blocked)
            $log->warning("Access attempted by blocked account", ["temporary_email" => $email]);
        
        if($ip_blocked)
            $log->warning("Access attempted by blocked ip ", ["temporary_email" => $email]);

        $error = "Invalid OTP";
    }

    unset_all_temp_credentials();

    return $error;
}

?>