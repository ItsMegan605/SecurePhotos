<?php
$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/recovery_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/MailManager.php";
require_once $class_folder . "/LogManager.php";

start_secure_session();

$csrf_tokens_valid = csrf_tokens_are_valid();

unset_csrf_token();

$password_token = null;

$new_password_valid = is_POST_string("new_password") && is_valid_password($_POST["new_password"]);
$old_password_valid = is_POST_string("old_password") && is_valid_password($_POST["old_password"]);

[$account_username, $account_email] = get_account_identifiers();
$contains_identifier = $new_password_valid && password_contains_identifier($_POST["new_password"], $account_username, $account_email);

$log = new LogManager("change_password_page");

if(is_authenticated()){ // if user is already logged in he/she is trying to change their password

    if(!empty($_POST)){
        $both_passwords_valid = $new_password_valid && $old_password_valid;

        $passwords_are_equal = $both_passwords_valid && $_POST["old_password"] === $_POST["new_password"];

        if(!$csrf_tokens_valid || !$both_passwords_valid || $passwords_are_equal || $contains_identifier) {
            log_bad_change_password_request($log, $csrf_tokens_valid, $new_password_valid, $old_password_valid, $both_passwords_valid, $passwords_are_equal, $contains_identifier);
            $error = "Invalid inputs";
        }else{
            change_password_attempt();
            include dirname($_SERVER['DOCUMENT_ROOT']) . "/private/info/password_changed.php"; // redirection regardless of outcome
            exit;        
        }
    }

}elseif(tokens_are_valid("recovery")){ // user is coming from mail

    $log->info("Received correct recovery token", ["recovery_email" => $_SESSION["recovery_email"]]);

    unset_token("recovery");
    $password_token = generate_token("change_password");
}
elseif(tokens_are_valid("change_password", FROM_POST)
        && $csrf_tokens_valid 
        && $new_password_valid
        && !$contains_identifier){

        $recovery_email = $_SESSION["recovery_email"];
        unset_all_recovery_tokens();
        recovery_password_attempt($recovery_email);
        
        include dirname($_SERVER['DOCUMENT_ROOT']) . "/private/info/password_changed.php"; // redirection regardless of outcome
        exit;        
}
else{
    $log->warning("Invalid recovery request");
    unset_all_recovery_tokens();
    http_response_code(400);
    include __DIR__ . "/../info/error.php";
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
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h3 id="auth-banner">Change your password</h3>
    
        <form id="auth_form" action="recover_account.php" method="POST"
              data-username="<?= htmlspecialchars($account_username) ?>" data-email="<?= htmlspecialchars($account_email) ?>">

            <?php if(is_authenticated()): ?>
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