<?php 
    require_once "./php/utility/auth_utilities.php";
    require_once "./php/utility/session_utilities.php";
    require_once "./php/utility/token_utilities.php";
    require_once "./php/utility/validity_checks.php";

    require_once "./php/class/LogManager.php";

    //$logger = new LogManager("index");

    start_secure_session();

    
    if(is_authenticated()){ // user is already logged in, and is redirected to main page
        header("Location: ./php/pages/main_menu.php");
        exit;
    }

    $error = "";

    if(is_POST_string("TYPE") && is_POST_string("email") && is_valid_email($_POST["email"])){

        if(csrf_tokens_are_valid()){   // aggiungere log!
            unset_csrf_token();
            $error = authenticate();    // aggiungere log!
        }else 
            $error = "Authentication error";

        if($error === ""){
            unset_csrf_token();
            session_regenerate_id(true);

            if($_POST["TYPE"] === "Login")
                header("Location: ./php/pages/main_menu.php");
            else
                header("Location: ./php/info/mail_sent.php");

            exit;
        }
    }

    $token = generate_csrf_token();

?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Photos</title>
    <link rel="stylesheet" href="css/style.css">
    

    <script src="js/index.js"></script>
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h2>Welcome to our beautiful website</h2>
    <h3 id="auth-banner">Login to our service</h3>

    
        <form id="auth_form" action="index.php" method="POST">

            <label class= "info-label" id="label-username" for="username" hidden >Username:</label>
            <input class="placeholder" id="username" name="username" type="text" pattern="^[A-Z0-9a-z_]{5,18}$" placeholder="Gianni" hidden>
            
            <label class= "info-label"  for="email" >Email:</label>
            <input class="placeholder" id="email" name="email" type="email" pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$" required placeholder="gianni@pancakes.com">

            <!-- CONTROLLARE REGEXP -->
            <label class= "info-label" for="password">Password:</label>
            <input class="placeholder"id="password" name="password" type="password"  required placeholder="SecurePassword1!">
            
            <label class= "info-label" id="label-retry" for="retry_password" hidden>Repeat Password:</label>
            <input class="placeholder" id="retry_password" name="retry_password" type="password" disabled hidden placeholder="...">
            
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($token) ?>" required>

            <button type="submit" id="submit" name="TYPE" value="Login" disabled>Login</button>
        </form>

        <a  class="click-action" href="/php/pages/recovery_mail.php">Recover account</a>
        
        <div id="mode-container">
            <p id="auth-hint">Do not have an account?</p>
            <button id ="change-button">Register now</button>
        </div>
        
        <?php 
            if($error !== ""){ // all the possible error strings are constant strings
                echo "<p id=\"error-mess\" style=\"color: red; font-size: 18px; text-align: center;\">" . htmlspecialchars($error) . "</p>";
                $error = "";
            }
        ?> 
        
        <p id="last_mode" hidden><?php 
            if(is_POST_string("TYPE") && $_POST["TYPE"] === "Register")
                echo "Register";
        ?></p>

    </div>
</body>
</html>

