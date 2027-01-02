<?php

require_once __DIR__ . "/validity_checks.php";

$class_folder = __DIR__ . "/../class";
require_once $class_folder . "/LogManager.php";

function fill_user_info(){
    $array = [];
    
    if(is_authenticated()){
        $array["user"] = $_SESSION["username"];
        $array["email"] = $_SESSION["email"];
        $array["role"] = get_role();
    }

    return $array;
}

function log_bad_index_request(LogManager $log){
    $content = [];
    $string = "";
    if(!isset($_POST["TYPE"])){
        $string = "TYPE parameter is missing";
    }else{
        $string = "TYPE parameter is not a string";
        $content["input_type"] = gettype($_POST["TYPE"]);
    }
    $log->warning($string, $content);
}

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

    $log->info("Login successful");
}

function log_collisions(LogManager $log, $username, $usernamePresent, $email, $emailPresent){
        
    $collisions = [];
    
    if($usernamePresent)
        $collisions["username"] = $username;

    if($emailPresent)
        $collisions["email"] = $email;
    
    if($usernamePresent || $emailPresent)
        $log->warning("Collided inputs", $collisions);

}

function log_bad_change_password_request(LogManager $log, $csrf_tokens_valid, $new_password_valid, $old_password_valid, $both_passwords_valid, $passwords_are_equal, $contains_identifier){

    $content = [];
    $content["csrf_token_valid"] = $csrf_tokens_valid;
    $content["new_password_valid"] = $new_password_valid;
    $content["old_password_valid"] = $old_password_valid;
    $content["passwords_are_equal"] = $passwords_are_equal;
    $content["contains_identifier"] = $contains_identifier;
    
    $log->warning("Invalid inputs", $content);
}

function log_change_password($user, $old_password, $new_password, $changed){
    
    $log = new LogManager("change_password_attempt");

    $array = [];

    $array["outcome"] = ($changed) ? "OK" : "FAIL";

    if(is_null($user))
        $array["reason"] = "database";
    elseif($user === false)
        $array["reason"] = "user not found in the database";
    elseif(!password_verify($old_password, $user["password"]))
        $array["reason"] = "password does not match";
    elseif(password_verify($new_password, $user["password"]))
        $array["reason"] = "changed password to itself";
    elseif(!$changed)
        $array["reason"] = "query failed";
    
    if($changed)
        $log->info("Change attempt", $array);
    else
        $log->warning("Change attempt", $array);
}

function log_recovery_password($recovery_email, $changed){
    $log = new LogManager("recovery_password_attempt");
    
    $array = [];
    $array["recovery_email"] = $recovery_email;
    
    $array["outcome"] = ($changed) ? "OK" : "FAIL";
    
    if($changed)
        $log->info("Recovery attempt", $array);
    else
        $log->warning("Recovery attempt", $array);
}

function log_bad_recovery_email(LogManager $log){

    if(!isset($_POST["recovery_email"]))
        $content["email"] = "";
    elseif(!is_string($_POST["recovery_email"]))
        $content["email_type"] = gettype($_POST["recovery_email"]);
    else // invalid email format
        $content["email"] = $_POST["recovery_email"];

    $log->warning("Received invalid recovery email", $content);

}

function log_bad_OTP(LogManager $log){
    if(!isset($_POST["OTP_token"]))
        $content["OTP"] = "";
    elseif(!is_string($_POST["OTP_token"]))
        $content["OTP_token_type"] = gettype($_POST["OTP_token"]);
    else // invalid OTP format
        $content["OTP"] = $_POST["OTP_token"];

    $log->warning("Received invalid OTP format", $content);
}

function log_invalid_OTP(LogManager $log, $otp_present){
    $string = "";

    if(!$otp_present)
        $string = "OTP received while not being set";
    else
        $string = "OTP is expired";

    $log->warning($string);
}

function log_failed_OTP_attempt(LogManager $log, $otp_valid, $account_blocked, $ip_blocked, $email){
    
    if(!$otp_valid)
        $log->warning("Received OTP does not match", ["temporary_email" => $email]);
    
    if($account_blocked)
        $log->warning("Access attempted by blocked account", ["temporary_email" => $email]);
    
    if($ip_blocked)
        $log->warning("Access attempted by blocked ip ", ["temporary_email" => $email]);
}

function log_bad_photo_id(LogManager $log){

    $string = "";
    $content = [];

    if(!isset($_GET["id"]))
        $string = "Photo id not set";
    elseif(!is_string($_GET["id"])){
        $string = "Photo id is not a string";
        $content["photo_id_type"] = gettype($_GET["id"]);
    }else{
        $string = "Photo id has not a valid format";
        $content["photo_id"] = $_GET["id"];
    }
    
    $log->warning($string, $content);
}

function log_admin_resource_request($file){
    $log = new LogManager("admin_resource_request");
    $content = [];
    $content["page"] = basename($file);
    $log->warning("Requested administrator page with no admin privileges", $content);
}

function log_no_auth_request($file){
    $log = new LogManager("resource_request");
    $log->warning("Requested page with no authentication", ["page" => basename($file)]);
}

function log_with_auth_request($file){
    $log = new LogManager("resource_request");
    $content = [];
    $content["page"] = basename($file);
    $log->warning("Requested no-authentication page with authentication", $content);
}

function log_info_page_request($file){
    $log = new LogManager("info_page_request");
    $log->warning("Direct request to info page", ["page" => basename($file)]);
}

function log_bad_img_description(LogManager $log, $description_len){
    $content = [];
    $content["description_length"] = $description_len;
    $log->warning("Image description is too long", $content);
}

function log_bad_upload_field(LogManager $log, $field){
    $content = [];
    $content["outcome"] = "FAIL";

    if(!isset($_POST[$field]))
        $content["reason"] = $field . " missing";
    elseif(!is_string($_POST[$field])){
        $content["reason"] = $field . " not string";
        $content["received_" . $field . "_type"] = gettype($_POST[$field]);
    }elseif(!mb_check_encoding($_POST[$field], "UTF-8")){
        $content["reason"] = $field . " invalid encoding";
        $content["received_" . $field . "_length"] = strlen($_POST[$field]);
    }else{
        $content["reason"] = $field . " invalid";
        $content["received_" . $field] = $_POST[$field];
    }

    $log->warning("Image upload", $content);
}

function log_bad_file_upload(LogManager $log){
    $content = [];
    
    $content["outcome"] = "FAIL";

    if(!isset($_FILES["photo"]))
        $content["reason"] = "Image is not present";
    elseif(!is_string($_FILES["photo"]["name"]))
        $content["reason"] = "Bad image name";
    elseif($_FILES["photo"]["error"] !== UPLOAD_ERR_OK)
        $content["reason"] = "Upload failed";
    else
        $content["reason"] = "Unknown"; 

    $log->warning("Image upload", $content);
}

function log_bad_file_extension(LogManager $log, $extension){
    $content = [];
    $content["outcome"] = "FAIL";
    $content["reason"] = "Bad file extension";
    $content["extension"] = $extension;

    $log->warning("Image upload", $content);
}

function log_bad_file_size(LogManager $log, $file_size){
    $content = [];
    $content["outcome"] = "FAIL";
    $content["reason"] = "Bad file size";
    $content["file_size"] = $file_size;
    
    $log->warning("Image upload", $content);
}

function log_bad_file_content(LogManager $log, $info){
    $content = [];
    $content["outcome"] = "FAIL";

    if($info === false)
        $content["reason"] = "File is not an image";
    else{ // valid image, but its format is not allowed
        $content["reason"] = "Bad image format";
        $content["detected_type"] = $info["mime"];
    }

    $log->warning("Image upload", $content);
}

function log_successful_file_upload(LogManager $log, $file_id, $premium){
    $content = [];
    $content["outcome"] = "OK";
    $content["photo_id"] = $file_id;
    $content["premium"] = $premium;
    $log->info("Image upload", $content);
}

function log_failed_file_upload(LogManager $log, $reason){
    $content = [];
    $content["outcome"] = "FAIL";
    $content["reason"] = ($reason === "FULL") ? "User ran out of memory" : "Database insert failed";
    
    $log->warning("Image upload", $content);
}

function log_bad_role_change(LogManager $log, $field = ""){
    
    $content = [];

    if(!isset($_POST[$field]))
        $content["reason"] = $field . " missing";
    elseif(!is_string($_POST[$field])){
        $content["reason"] = $field . " not string";
        $content["received_" . $field . "_type"] = gettype($_POST[$field]);
    }else{ 
        $content["reason"] = $field . " invalid";
        $content["received_" . $field] = $_POST[$field];
    }
    
    $log->warning("Role change failed", $content);
}

function log_role_change_request(LogManager $log){
    $content = [];

    $content["target_user"] = $_POST["username"];
    $content["target_role"] = $_POST["role"];

    $log->info("role change attempt", $content);
}

?>