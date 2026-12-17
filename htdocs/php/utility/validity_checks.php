<?php

    require_once __DIR__ . "/../class/UsersDatabaseManager.php";

    const USER_PATTERN = "/^[A-Za-z0-9_]{5,18}$/";
    const PASSW_PATTERN = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}$/";
    const OTP_PATTERN = "/^[A-Z0-9]{6}$/";
    const PHOTO_ID_PATTERN = '/^[0-9a-f]{32}\.(jpg|jpeg|png|gif)$/i'; // id is not lowercase hexadecimal plus extension
    
    const EMAIL_LENGTH = 40;
    const MAX_PHOTO_ID_LEN = 40;

    function is_valid_username($username){
        return preg_match(USER_PATTERN,$username);
    }

    function is_valid_password($password){
        return preg_match(PASSW_PATTERN,$password);
    }

    function is_valid_email($email){
        return strlen($email) <= EMAIL_LENGTH && filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    function is_valid_OTP($otp){
        return preg_match(OTP_PATTERN, $otp);
    }

    function is_valid_photo_id($photo_id){
        return preg_match(PHOTO_ID_PATTERN, $photo_id);
    }

    function is_POST_string($key){   
        return (isset($_POST[$key]) && is_string($_POST[$key]));
    }

    function is_GET_string($key){
        return (isset($_GET[$key]) && is_string($_GET[$key]));
    }

    function is_authenticated(){
        return isset($_SESSION["email"]);
    }
    
    function get_role(){
        $db = new UsersDatabaseManager();
        $user = $db->getUser($_SESSION["email"]);
        return (!is_null($user)) ? $user["role"] : "NORMAL"; // if error occurs, user is considered without priviledges
    }

    function has_role($role){
        $user_role = get_role();
        return $user_role === $role;
    }

?>