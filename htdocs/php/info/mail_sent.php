<?php

require_once "../utility/session_utilities.php";
require_once "../utility/validity_checks.php";
require_once __DIR__ . "/../utility/log_utilities.php";

start_secure_session();

if(is_authenticated()){ // user is already logged in, and is redirected to main page
    log_with_auth_request(__FILE__);
    header("Location: /php/pages/main_menu.php");
    exit;
}

?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email sent!</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Mail verification sent!</h1>

    <a href="../../index.php" class="click-action">Go Back</a>

    </div>
</body>
</html>