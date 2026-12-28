<?php
$utility_folder = __DIR__ . "/../utility";
require_once $utility_folder . "/token_utilities.php";

$token = generate_csrf_token();
?>

<!----------------- Web page ------------------>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check OTP</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/menu.css">
    <script src="/js/otp.js"></script>
    
</head>
<body>
    <div id ="page-background">
    <h1>
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h1>Insert the OTP sent by mail</h1>
    <form id="auth_form" action="index.php" method="POST">

            <label class= "info-label" id="label-otp" for="OTP">OTP:</label>
            <input class="placeholder" id="OTP_token" name="OTP_token" type="text" pattern="^[A-Z0-9]{6}$" maxlength="6" placeholder="123456" required>
            
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($token) ?>" required>

            <button type="submit" id="submit" name="TYPE" value="Check_OTP" disabled>Send OTP</button>
        </form>

    <a href="/index.php" class="click-action">Go Back</a>

    </div>
</body>
</html> 