<?php

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/log_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/UsersDatabaseManager.php";

start_secure_session();

if(is_authenticated()){ // user is already logged in, and is redirected to main page
    log_info_page_request(__FILE__);
    log_with_auth_request(__FILE__);
    header("Location: /php/pages/main_menu.php");
    exit;
}

$log = new LogManager("mail_verified_page");

if(tokens_are_valid("email")){
    
    $username = $_SESSION["temp_reg_username"];
    $email = $_SESSION["temp_reg_email"];
    $password = $_SESSION["temp_reg_password"];
    
    unset_all_temp_credentials();
    
    $db = new UsersDatabaseManager();

    if(!$db->insertUser($username, $password, $email)){ // insertUser already logs its failure
        clear_session();  
        //$log->error("Mail verification failed");
        http_response_code(500);
        include __DIR__ . "/error.php";
        exit;
    }

    session_regenerate_id(true);
        
    $_SESSION["username"] = $username; 
    $_SESSION["email"] = $email;
    $_SESSION['password_changed_at'] = date("Y-m-d H:i:s", time());

    $log->info("Mail verified and user created");
}
else{
    $log->warning("Invalid email token");
    unset_token("email");
    http_response_code(400);
    include __DIR__ . "/error.php";
    exit;
}
?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mail verified</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Mail verification succeeded</h1>

    <a href="../pages/main_menu.php" class="click-action">Back to main menu</a>

    </div>
</body>
</html>