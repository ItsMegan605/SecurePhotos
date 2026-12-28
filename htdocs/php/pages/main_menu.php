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
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Main Menu</h1>
    <p class="welcome">Welcome <?php echo htmlspecialchars($_SESSION["username"]);  ?>!</p>
    <p class="role">Role: <?php echo htmlspecialchars(get_role()); ?> USER</p>



    <a href="profile.php" class="click-action">View Profile</a>     <!-- Mostrare le foto  -->
    <a href="upload_photo.php" class="click-action">Upload photo</a>
    <a href="search_photo.php" class="click-action">Search Photo</a>

    <?php 
        if(has_role("ADMIN")){
            echo "<a href=\"../admin/dashboard.php\" class=\"click-action\">Admin Dashboard</a>";
        }
    ?>

    <a href="logout.php" class="logout">Logout</a>

    </div>
</body>
</html>