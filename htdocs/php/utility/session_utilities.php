<?php


require_once __DIR__ . "/validity_checks.php";

$class_folder = __DIR__ . "/../class";

require_once $class_folder . "/UsersDatabaseManager.php";
require_once $class_folder . "/LogManager.php";


const SESSION_TIMEOUT = 10*60;  // 10 minutes

function update_last_access(){
    if(isset($_SESSION["last_access"]) && time() - $_SESSION["last_access"] > SESSION_TIMEOUT){
        if(is_authenticated()){
            $log = new LogManager("session");
            $log->info("Session expired", ["inactive_for" => time() - $_SESSION["last_access"]]);
        }
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION["last_access"] = time();

    if(is_authenticated()){
        $db_user = new UsersDatabaseManager();
        $changed = $db_user->hasPasswordChanged($_SESSION["email"], $_SESSION["password_changed_at"]);
        if(is_null($changed) || $changed){
            $log = new LogManager("session");
            if(is_null($changed))
                $log->warning("Session closed: could not verify password change (DB error)");
            else
                $log->info("Session closed: password changed elsewhere");
            session_unset();
            session_regenerate_id(true);
        }
    }
}

function start_secure_session(){    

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