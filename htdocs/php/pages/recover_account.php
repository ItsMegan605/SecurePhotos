<?php

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/token_utilities.php";
require_once __DIR__ . "/../utility/recovery_utilities.php";
require_once __DIR__ . "/../class/MailManager.php";
require_once __DIR__ . "/../class/LogManager.php";

start_secure_session();

$csrf_tokens_valid = csrf_tokens_are_valid();

unset_csrf_token();

$password_token = null;

$new_password_valid = is_POST_string("new_password") && is_valid_password($_POST["new_password"]);
$old_password_valid = is_POST_string("old_password") && is_valid_password($_POST["old_password"]);

$log = new LogManager("change_password_page");

if(is_authenticated()){ // if user is already logged in he/she is trying to change their password

    $both_passwords_valid = $new_password_valid && $old_password_valid;

    $passwords_are_equal = $both_passwords_valid && $_POST["old_password"] === $_POST["new_password"];
    
    if(is_OTP_set()){
        $otp_valid = tokens_are_valid("OTP", FROM_POST);
        if(!$otp_valid || !$csrf_tokens_valid || !$both_passwords_valid || $passwords_are_equal) {
            log_bad_change_password_request($log, $otp_valid, $csrf_tokens_valid, $new_password_valid, $old_password_valid, $both_passwords_valid, $passwords_are_equal);
            $error = "Invalid inputs";
        }else{
            unset_token("OTP");
            change_password_attempt();
            exit;        
        }
    }
    
    if(is_token_expired("OTP")){
        $msg = "OTP has been sent to your email";
        $mailer = new MailManager($_SESSION["email"]);
        $mailer->sendOTP();
    }

}elseif(tokens_are_valid("recovery")){ // user is coming from mail

    $log->info("Received correct recovery token", ["recovery_email" => $_SESSION["recovery_email"]]);

    unset_token("recovery");
    $password_token = generate_token("change_password");
}
elseif(tokens_are_valid("change_password", FROM_POST)
        && $csrf_tokens_valid 
        && $new_password_valid){

        $recovery_email = $_SESSION["recovery_email"];
        unset_all_recovery_tokens($log);
        recovery_password_attempt($recovery_email);
        exit;        
}
else{
    $log->warning("Invalid recovery request");
    unset_all_recovery_tokens();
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
    <script src="/js/recover_account.js"></script>
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h3 id="auth-banner">Change your password</h3>
    
        <form id="auth_form" action="recover_account.php" method="POST">

            <?php if(is_authenticated()): ?>
                <?php if(isset($msg) && $msg !== ""): ?>
                    <p id="OTP-mess" style="color: green; font-size: 18px; text-align: center;"><?= htmlspecialchars($msg) ?></p>
                <?php endif; ?>
                <h4>Insert the OTP code recieved by email</h4>
                <label for="OTP_token">OTP:</label>
                <input class="placeholder" id="OTP_token" name="OTP_token" type="text" pattern="^[A-Z0-9]{6}$" minlength="6" maxlength="6" autocomplete="one-time-code" required placeholder="A1B2C3">

                <!-- solo per chi Ã¨ loggato: chi recupera l'account non conosce la vecchia password -->
                <label class="info-label" for="old_password">Old Password:</label>
                <input class="placeholder" id="old_password" name="old_password" type="password" required placeholder="OldSecurePassword1!">
            <?php endif; ?>

            <label class="info-label" for="new_password">New Password:</label>
            <input class="placeholder" id="new_password" name="new_password" type="password" required placeholder="SecurePassword1!">

            <label class="info-label" id="label-retry" for="retry_password">Repeat Password:</label>
            <input class="placeholder" id="retry_password" name="retry_password" type="password" required placeholder="...">

            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($token) ?>">

            <?php if($password_token !== null): ?>
                <!-- token del recupero: presente solo se si arriva dal link della mail -->
                <input name="change_password_token" type="hidden" value="<?= htmlspecialchars($password_token) ?>">
            <?php endif; ?>

            <button type="submit" id="submit" name="TYPE" value="ChangePassword">Change password</button>
        </form>

        <?php if(isset($error) && $error !== ""): ?>
            <p id="error-mess" style="color: red; font-size: 18px; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if(is_authenticated()): ?>
            <a href="/php/pages/main_menu.php" class="click-action">Back to Main Menu</a>
        <?php else: ?>
            <a href="/index.php" class="click-action">Back to Login</a>
        <?php endif; ?>

    </div>
</body>
</html>