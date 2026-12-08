<?php

require_once "../utility/session_utilities.php";
require_once "../utility/validity_checks.php";
require_once "../utility/token_utilities.php";
require_once "../class/DatabaseManager.php";
require_once "../class/MailManager.php";


start_secure_session();

$csrf_tokens_valid = csrf_tokens_are_present() && csrf_tokens_are_equals();

if(is_authenticated()){ // if user is already logged in he/she is trying to change their password
  
    $inputs_valid = is_POST_string("old_password") && is_valid_password($_POST["old_password"]) &&
                    is_POST_string("new_password") && is_valid_password($_POST["new_password"]);

    if($csrf_tokens_valid && $inputs_valid){

        unset_csrf_token();
        $db = new DatabaseManager();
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
        header("Location: ../info/password_changed.php");
        exit;        
    }

}elseif(verification_tokens_are_present("recovery") && verification_tokens_are_equals("recovery")){ // user is coming from mail

    unset_verification_token("recovery");
    $_SESSION["token_ok"] = "valid";

}
elseif(isset($_SESSION["token_ok"]) && isset($_SESSION["recovery_email"])){

    unset($_SESSION['token_ok']);

    $inputs_valid = is_POST_string("new_password") && is_valid_password($_POST["new_password"]);

    $changed = false;

    if($csrf_tokens_valid && $inputs_valid){
        unset_csrf_token();
        $password = password_hash($_POST["new_password"], PASSWORD_ARGON2ID);
        $db = new DatabaseManager();

        $changed = $db->modifyPassword($_SESSION["recovery_email"], $password);
        
    }

    $mailer = new MailManager($_SESSION["recovery_email"]);

    $mailer->notifyPasswordChangeOutcome($changed);

    // redirection regardless of outcome
    $_SESSION["password_changed"] = true;
    header("Location: ../info/password_changed.php");
    exit;        
}
else{
    unset_csrf_token();
    unset_verification_token("recovery");
    http_response_code(400);
    include "../info/error.php";
    exit;
}

$token = generate_csrf_token();

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover account</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h3 id="auth-banner">Change your password</h3>
    
        <form id="auth_form" action="recover_account.php" method="POST">
            
            <label class= "info-label"  for="old_password" <?= ((is_authenticated()) ? "" : "hidden")?>>Old Password:</label>
            <input class="placeholder" id="old_password" name="old_password" type="password" <?= ((is_authenticated()) ? "required" : "hidden")?> placeholder="OldSecurePassword1!">

            
            <label class= "info-label" for="new_password">Password:</label>
            <input class="placeholder" id="new_password" name="new_password" type="password" required placeholder="SecurePassword1!">
            
            <label class= "info-label" id="label-retry" for="retry_password">Repeat Password:</label>
            <input class="placeholder" id="retry_password" name="retry_password" type="password" required placeholder="...">
            
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($token)?>">

            <button type="submit" id="submit" name="TYPE" value="ChangePassword">Change password</button>
        </form>

        <a href="main_menu.php" class="click-action">Back to Main Menu</a>

    </div>
</body>
</html>
