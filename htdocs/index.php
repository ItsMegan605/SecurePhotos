<?php 

    $utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
    require_once $utility_folder . "/auth_utilities.php";
    require_once $utility_folder . "/session_utilities.php";
    require_once $utility_folder . "/token_utilities.php";
    require_once $utility_folder . "/validity_checks.php";
    
    $class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
    require_once $class_folder . "/LogManager.php";

    start_secure_session();

    if(is_authenticated()){ // user is already logged in, and is redirected to main page
        header("Location: /php/pages/main_menu.php");
        exit;
    }

    $error = "";

    $csrf_token_valid = csrf_tokens_are_valid();
    unset_csrf_token();

    $log = new LogManager("index");

    if(!empty($_POST)){
        if(is_POST_string("TYPE")){
            if($csrf_token_valid){ 
                $error = authenticate();    
            }else{
                $log->warning("Invalid csrf tokens");
                $error = "Invalid request";
            }
        }else{
            log_bad_index_request($log);
            $error = "Invalid request";
        }
                
        if($error === ""){ // if inputs are correct, we enter here regardless
            session_regenerate_id(true);

            switch ($_POST["TYPE"]) {
            
                case "Login": 
                    include dirname($_SERVER['DOCUMENT_ROOT']) . "/private/info/otp_check.php";
                    break;
                    
                case "Register":
                    include dirname($_SERVER['DOCUMENT_ROOT']) . "/private/info/mail_sent.html"; 
                    break; 

                case "Check_OTP":
                    header("Location: /php/pages/main_menu.php");
                    break;

                default:
                    break;
            } 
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
    <script src="js/password_rules.js"></script>
    <script src="js/index.js"></script>
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h2>Welcome to our beautiful website</h2>
    <h3 id="auth-banner">Login to our service</h3>

    
        <form id="auth_form" action="index.php" method="POST">

            <label class= "info-label" id="label-username" for="username" hidden >Username:</label>
            <input class="placeholder" id="username" name="username" type="text" pattern="^[A-Z0-9a-z_]{5,18}$" placeholder="Gianni" hidden>
            
            <label class= "info-label"  for="email" >Email:</label>
            <input class="placeholder" id="email" name="email" type="email" maxlength="40" pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$" required placeholder="gianni@hotmail.com">

            <label class= "info-label" for="password">Password:</label>
            <input class="placeholder"id="password" name="password" type="password"  required placeholder="SecurePassword1!">
            
            <label class= "info-label" id="label-retry" for="retry_password" hidden>Repeat Password:</label>
            <input class="placeholder" id="retry_password" type="password" disabled hidden placeholder="...">
            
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

