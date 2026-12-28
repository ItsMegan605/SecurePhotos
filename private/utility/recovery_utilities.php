<?php

require_once __DIR__ . "/log_utilities.php";
require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/token_utilities.php";

$class_folder = __DIR__ . "/../class";

require_once $class_folder . "/UsersDatabaseManager.php";
require_once $class_folder . "/MailManager.php";
require_once $class_folder . "/LogManager.php";


function change_password_attempt(){

    $old_password = $_POST["old_password"];
    $new_password = $_POST["new_password"];
    
    $db = new UsersDatabaseManager();
    $user = $db->getUser($_SESSION["email"]);

    $changed = false;

    if($user && password_verify($old_password, $user["password"])){     
        $password = password_hash($new_password, PASSWORD_ARGON2ID);
        $changed = $db->modifyPassword($_SESSION["email"], $password);
    }
    
    $mailer = new MailManager($_SESSION["email"]);
    
    $mailer->notifyPasswordChangeOutcome($changed);
    
    log_change_password($user, $old_password, $new_password, $changed); // passwords only used for comparison
}


function recovery_password_attempt($recovery_email){
    
    $changed = false;

    $password = password_hash($_POST["new_password"], PASSWORD_ARGON2ID);
    $db = new UsersDatabaseManager();

    $changed = $db->modifyPassword($recovery_email, $password);     
        
    $mailer = new MailManager($recovery_email);
        
    $mailer->notifyPasswordChangeOutcome($changed);
    
    log_recovery_password($recovery_email, $changed);
}

?>