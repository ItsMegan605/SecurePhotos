<?php
require_once __DIR__ . "/validity_checks.php";
require_once __DIR__ . "/token_utilities.php";
require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";

function change_password_attempt(){
    unset_csrf_token();
    $db = new UsersDatabaseManager();
    $user = $db->getUser($_SESSION["email"]);

    $changed = false;

    if(!is_null($user) && password_verify($_POST["old_password"], $user["password"])){     
        $password = password_hash($_POST["new_password"], PASSWORD_ARGON2ID);
        $changed = $db->modifyPassword($_SESSION["email"], $password);
    }

    $mailer = new MailManager($_SESSION["email"]);

    $mailer->notifyPasswordChangeOutcome($changed);

    // redirection regardless of outcome
    $_SESSION["password_changed"] = true;
    include __DIR__ . "/../info/password_changed.php";
    exit;
}


function recovery_password_attempt(){
    $changed = false;

    unset_token("recovery");
    unset_csrf_token();
    $password = password_hash($_POST["new_password"], PASSWORD_ARGON2ID);
    $db = new UsersDatabaseManager();

    $changed = $db->modifyPassword($_SESSION["recovery_email"], $password);     
        
    $mailer = new MailManager($_SESSION["recovery_email"]);
        
    $mailer->notifyPasswordChangeOutcome($changed);
        
    // redirection regardless of outcome
    $_SESSION["password_changed"] = true;
    include __DIR__ . "/../info/password_changed.php";
    exit;
}

?>