<?php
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
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Operation completed</h1>
    <h2>A mail has been sent to your account with the outcome of the operation</h2>

    <a href="/index.php" class="click-action">Go Back</a>

    </div>
</body>
</html>