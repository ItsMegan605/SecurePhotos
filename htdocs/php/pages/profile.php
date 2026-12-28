<?php
$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";

require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/log_utilities.php";

start_secure_session();

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    header("Location: /index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile page</title>
    <link rel="stylesheet" href="../../css/style.css">    
    <link rel="stylesheet" href="../../css/profile.css">    
</head>

<body>

    <div id ="page-background">
        <h1>
            <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
        </h1>
        <h1>Profile Page</h1>

        <div class = "profile-info">
            <p class= "user-details" >USERNAME: <?php echo htmlspecialchars($_SESSION["username"]);  ?></p>
            <p class= "user-details" >EMAIL: <?php echo htmlspecialchars($_SESSION["email"]);  ?></p>
            <p class= "user-details" >ROLE: <?php echo htmlspecialchars(get_role()); ?></p>
        </div>

        <a href="change_password.php" class="click-action">Change Password</a>
        <a href="main_menu.php" class="click-action">Back to Main Menu</a>        

    </div>

</body>

</html>