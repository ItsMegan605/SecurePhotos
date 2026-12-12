<?php

require_once __DIR__ . "/../class/LogManager.php";
require_once __DIR__ . "/../utility/validity_checks.php";


function fill_user_info(){
    $array = [];
    $array["user"] = $_SESSION["username"];
    $array["email"] = $_SESSION["email"];
    $array["role"] = $_SESSION["role"];

    return $array;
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

    $user_info = fill_user_info();
    
    $log->info("Login successful", $user_info);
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

function log_change_password($user, $old_password, $new_password, $changed){
    
    $log = new LogManager("Change password attempt");

    $array = fill_user_info();

    $array["outcome"] = ($changed) ? "OK" : "FAIL";

    if(is_null($user))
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
    $log = new LogManager("Recovery password attempt");
    
    $array = [];
    $array["recovery_email"] = $recovery_email;
    
    $array["outcome"] = ($changed) ? "OK" : "FAIL";
    
    if($changed)
        $log->info("Recovery attempt", $array);
    else
        $log->warning("Recovery attempt", $array);
}

function log_bad_photo_id($id){
    $log = new LogManager("check_photo_id");

    if(!isset($id)){
        $log->warning("Photo id not set");
        return;
    }

    if(!is_string($id)){
        $log->warning("Photo id is not a string", ["photo_id" => $id]);
        return;
    }

    if(!preg_match(PHOTO_ID_PATTERN, $id)){
        $log->warning("Photo id has not a valid format", ["photo_id" => $id]);
        return;
    }

    $log->info("Photo id format check succeded", ["photo_id" => $id]);
}

function log_admin_resource_request($file){
    $log = new LogManager("Admin_resource_request");
    $content = fill_user_info();
    $content["page"] = basename($file);
    $log->warning("Requested administrator page with no admin privileges", $content);
}

function log_no_auth_request($file){
    $log = new LogManager("Resource_request");
    $log->warning("Requested page with no authentication", ["page" => basename($file)]);
}

function log_with_auth_request($file){
    $log = new LogManager("Resource_request");
    $content = fill_user_info();
    $content["page"] = basename($file);
    $log->warning("Requested no-authentication page with authentication", $content);
}

function log_info_page_request($file){
    $log = new LogManager("Info_page_request");
    $log->warning("Direct request to info page", ["page" => basename($file)]);
}

function log_bad_img_description(LogManager $log, $description_len){
    $content = fill_user_info();
    $content["description_length"] = $description_len;
    $log->warning("Image description is too long", $content);
}

function log_bad_file_upload(LogManager $log){
    $content = fill_user_info();
    
    $content["outcome"] = "FAIL";

    if(!isset($_FILES["photo"]))
        $content["reason"] = "Image is not present";
    elseif(!is_string($_FILES["photo"]["name"]))
        $content["reason"] = "Bad image name";
    elseif($_FILES["photo"]["error"] !== UPLOAD_ERR_OK)
        $content["reason"] = "Upload failed";
    else
        $content["reason"] = "Unknown"; // base case

    $log->warning("Image upload", $content);
}

function log_bad_file_extension(LogManager $log, $extension){
    $content = fill_user_info();
    $content["outcome"] = "FAIL";
    $content["reason"] = "Bad file extension";
    $content["extension"] = $extension;

    $log->warning("Image upload", $content);
}

function log_bad_file_size(LogManager $log, $file_size){
    $content = fill_user_info();
    $content["outcome"] = "FAIL";
    $content["reason"] = "Bad file size";
    $content["file_size"] = $file_size;
    
    $log->warning("Image upload", $content);
}

function log_successful_file_upload(LogManager $log){
    $content = fill_user_info();
    $content["outcome"] = "OK";
    $log->info("Image upload", $content);
}

function log_failed_file_upload(LogManager $log, $reason){
    $content = fill_user_info();
    $content["outcome"] = "FAIL";
    $content["reason"] = ($reason === "FULL") ? "User ran out of memory" : "Database insert failed";
    
    $log->warning("Image upload", $content);
}

?>