<?php

    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header("Content-Security-Policy: script-src 'self'; frame-ancestors 'none'");
    header("X-XSS-Protection: 1; mode=block");
    
    if(http_response_code() < 400){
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
    <title><?php echo "error ". htmlspecialchars(http_response_code()); ?></title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/menu.css">
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Error page</h1>


    <h2><?php
    echo "error ". htmlspecialchars(http_response_code());
    ?></h2>

    <a href="../../index.php" class="click-action">Back to main menu</a>

    </div>
</body>
</html>