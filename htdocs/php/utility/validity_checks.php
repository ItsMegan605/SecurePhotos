<?php

    require_once __DIR__ . "/user_utilities.php";

    const USER_PATTERN = "/^[A-Za-z0-9_]{5,18}\z/"; // \z (non $): $ accetterebbe un \n finale, due username "uguali"
    const PASSW_PATTERN = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-])[A-Za-z\d@$!%*?&.#_-]{8,32}\z/"; // \z (non $): $ accetterebbe un \n finale
    const OTP_PATTERN = "/^[A-Z0-9]{6}\z/"; // \z (non $): $ accetterebbe un \n finale
    const PHOTO_ID_PATTERN = '/^[0-9a-f]{32}\.(jpg|jpeg|png|gif)\z/i'; // \z (non $): $ accetterebbe un \n finale
    
    const MIN_FRAGMENT = 4; // minimum length of a username/email substring forbidden in the password

    const EMAIL_LENGTH = 40;
    const MAX_PHOTO_ID_LEN = 40;

    function is_valid_username($username){
        return preg_match(USER_PATTERN,$username);
    }

    function is_valid_password($password){
        return preg_match(PASSW_PATTERN,$password);
    }

    // true if the password contains at least MIN_FRAGMENT consecutive characters of the identifier (case insensitive)
    function contains_fragment($password, $identifier){
        $password = strtolower($password);
        $identifier = strtolower($identifier);

        for($i = 0; $i + MIN_FRAGMENT <= strlen($identifier); $i++){
            if(strpos($password, substr($identifier, $i, MIN_FRAGMENT)) !== false)
                return true;
        }
        return false;
    }

    // only for NEW passwords: login and old password must not be subject to this rule.
    // only the part of the email before the @ is considered, the domain does not identify the user
    function password_contains_identifier($password, $username, $email){
        return contains_fragment($password, $username)
            || contains_fragment($password, explode("@", $email)[0]);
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
        return (isset($_SESSION["username"]) && isset($_SESSION["email"]));
    }
    
    function has_role($role){
        $user_role = get_role();
        return $user_role === $role;
    }

?>