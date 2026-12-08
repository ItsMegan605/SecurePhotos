<?php

require_once "../utility/session_utilities.php";
require_once "../utility/validity_checks.php";
require_once "../utility/token_utilities.php";
require_once "../class/DatabaseManager.php";

start_secure_session();

if(is_authenticated()){ // user is already logged in, and is redirected to main page
    header("Location: /php/pages/main_menu.php");
    exit;
}

if(verification_tokens_are_present("email") && verification_tokens_are_equals("email")){
    
    unset_verification_token("email");
    
    $username = $_SESSION["temp_username"];
    $password = $_SESSION["temp_password"];
    $email = $_SESSION["temp_email"];
    
    unset($_SESSION["temp_username"]);
    unset($_SESSION["temp_password"]);
    unset($_SESSION["temp_email"]);
    
    session_regenerate_id(true);

    $db = new DatabaseManager();
    if(!$db->insertUser($username, $password, $email)){   
        http_response_code(500);
        include "../info/error.php";
        exit;
    }
        
    $_SESSION["username"] = $username; 
    $_SESSION["email"] = $email;
    $_SESSION["role"] = "NORMAL";
}
else{
    unset_verification_token("email");
    http_response_code(400);
    include "../info/error.php";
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
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Mail verification succeeded</h1>

    <a href="../../index.php" class="click-action">Back to main menu</a>

    </div>
</body>
</html>