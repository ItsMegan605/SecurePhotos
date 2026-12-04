<?php

require_once "../utility/session_utilities.php";
require_once "../utility/role_utilities.php";

start_secure_session();

if(!is_authenticated()){
    header("Location: /index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Photo</title>
    <link rel="stylesheet" href="../../css/style.css">    
</head>

<body>

    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Search Photo</h1>



    <a href="main_menu.php" class="click-action">Back to Main Menu</a>        

   </div>

</body>

</html>