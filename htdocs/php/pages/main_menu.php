<?php

require_once "../utility/session_utilities.php";
require_once "../utility/role_utilities.php";

start_secure_session();

if(!is_authenticated()){
    header("Location: /index.php");
    exit;
}

?>



<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main Menu</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Main Menu</h1>
    <p class="welcome">Welcome <?php echo htmlspecialchars($_SESSION["username"]);  ?>!</p>
    <p class="role">Role: <?php echo htmlspecialchars($_SESSION["role"]); ?> USER</p>



    <a href="profile.php" class="click-action">View Profile</a>     <!-- Mostrare le foto  -->
    <a href="upload_photo.php" class="click-action">Upload photo</a>
    <a href="search_photo.php" class="click-action">Search Photo</a>

    <?php 
        if($_SESSION["role"] === "ADMIN"){
            echo "<a href=\"../admin/dashboard.php\" class=\"click-action\">Admin Dashboard</a>";
        }
    ?>

    <a href="../auth/logout.php" class="logout">Logout</a>

   </div>
</body>
</html>