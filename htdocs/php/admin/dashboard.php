<?php

    require_once "../utility/session_utilities.php";
    require_once "../utility/role_utilities.php";

    start_secure_session();

    if(!has_role("ADMIN")){
        http_response_code(403);
        include "../error/error.php";
        exit;
    }
?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    <link rel="stylesheet" href="../../css/profile.css">
    <link rel="stylesheet" href="../../css/admin.css">
    <title>Admin Panel</title>
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Admin Dashboard</h1>
        <div class = "profile-info">
        <p class= "user-details" >Promote/demote a user</p>
    </div>
    
    <a href="../auth/logout.php" class="logout">Logout from the service </a>
    </div>
</body>
</html>