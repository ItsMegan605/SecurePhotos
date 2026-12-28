<?php

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";

require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/log_utilities.php";
require_once $utility_folder . "/access_control.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/UsersDatabaseManager.php";
require_once $class_folder . "/MailManager.php";
require_once $class_folder . "/LogManager.php";

start_secure_session();

$log = new LogManager("recovery_mail");

if(is_authenticated()){
    log_with_auth_request(__FILE__);
    http_response_code(403); 
    include __DIR__ . "/../info/error.php";
    exit;
}
    
$msg = "";
    
$csrf_tokens_valid = csrf_tokens_are_valid();

if(!empty($_POST)){    

    if(!$csrf_tokens_valid){
        $log->warning("Invalid csrf tokens");
        $msg = "Invalid request.";
    }elseif(is_POST_string("recovery_email") && is_valid_email($_POST["recovery_email"])){

        $email = strtolower($_POST["recovery_email"]);

        if(!is_ip_blocked()){
            $db = new UsersDatabaseManager();
            $user = $db->getUser($email);
            
            $mail = new MailManager($email);
            unset_all_recovery_tokens();
            
            //se user = null, errore nel db -> loggato dal metodo
            if($user === false)
                $log->warning("Non-existent user requested", ["email" => $email]);
            elseif(!is_null($user) && can_send_email($email, "RECOVERY_MAIL") && $mail->sendRecoveryMail()){
                register_access($email, "RECOVERY_MAIL");
                $_SESSION["recovery_email"] = $email;
                $_SESSION["recovery_username"] = $user["username"];
            }
        }else
            $log->warning('Password recovery attempted by blocked IP', ["email" => $email]);
        
        // message shown regardless
        $msg = "Mail sent! Check your inbox.";
    }else{
        log_bad_recovery_email($log);
        $msg = "Invalid email format.";
    }
}

$token = generate_csrf_token();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recovery Account</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h3 id="auth-banner">Recover your account</h3>
    
        <form id="auth_form" action="recovery_mail.php" method="POST">
            <?php if($msg !== "") echo "<p>" . htmlspecialchars($msg) . "</p>"; ?>
            <label class= "info-label"  for="recovery_email">Email:</label>
            <input class="placeholder" id="recovery_email" name="recovery_email" type="email" pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$" maxlength="40" required placeholder="gianni@pancakes.com">
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($token)?>">
            
            <button type="submit" id="submit" name="TYPE" value="SendMail">Send Mail</button>
        </form>
        <a href="/index.php" class="click-action">Back to Initial Page</a>

    </div>
</body>
</html>