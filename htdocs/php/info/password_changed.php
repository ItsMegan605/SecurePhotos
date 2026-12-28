<?php

// this page should only be reached via "include" directive, and the session should already be active
if(session_status() !== PHP_SESSION_ACTIVE){
    $utility_folder = __DIR__ . "/../utility";
    require_once $utility_folder . "/session_utilities.php";
    require_once $utility_folder . "/validity_checks.php";
    require_once $utility_folder . "/log_utilities.php";

    start_secure_session();
    log_info_page_request(__FILE__);

    if(is_authenticated())
        header("Location: /php/pages/main_menu.php");
    else 
        header("Location: /index.php");
    
    exit;
}

session_unset();  // logout
session_regenerate_id(true);
?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password change</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Operation completed</h1>
    <h2>A mail has been sent to your account with the outcome of the operation</h2>

    <a href="/index.php" class="click-action">Go Back</a>

    </div>
</body>
</html>