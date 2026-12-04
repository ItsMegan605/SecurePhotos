<?php 
    require_once "./php/auth/auth.php";
    require_once "./php/utility/session_utilities.php";
    require_once "./php/utility/token_utilities.php";

    start_secure_session();

    
    if(isset($_SESSION["username"])){ // user is already logged in, and is redirected to main page
        header("Location: ./php/pages/main_menu.php");
        exit;
    }

    $error = "";

    if(isset($_POST["TYPE"]) && csrf_tokens_are_present()){

        if(csrf_tokens_are_equals()){ // aggiungere log!
            $error = authenticate(); // aggiungere log!
        }else 
            $error = "Authentication error";

        if($error === ""){
            unset_csrf_token();
            header("Location: ./php/pages/main_menu.php");
            exit;
        }

    }   

    generate_csrf_token();

?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Photos</title>
    <link rel="stylesheet" href="css/style.css">
    
    <!-- <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/core@3/dist/zxcvbn-ts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/language-common@3/dist/zxcvbn-ts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/language-en@3/dist/zxcvbn-ts.js"></script>
    -->
    <script src="js/index.js"></script>
</head>
<body>
    <div id="page-background">
    <h1>
        <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h2>Welcome to our beautiful website</h2>
    <h3>Login in to our service</h3>

    
        <form id="auth_form" action="index.php" method="POST">
            <!-- AGGIUNGERE INPUT NASCOSTO PER PREVENIRE DRIVE BY -->
            <label class= "info-label" for="username">Username:</label>
            <input class="placeholder" id="username" name="username" type="text" pattern="^[A-Z0-9a-z_]{5,18}$" required placeholder="Gianni">
            
            <label class= "info-label" id="label-email" for="email" hidden>Email:</label>
            <input class="placeholder" id="email" name="email" type="email"
            pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$"
            hidden placeholder="gianni@pancakes.com">

            <label class= "info-label" for="password">Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input class="placeholder"id="password" name="password" type="password"  required placeholder="SecurePassword1!">
            
            <label class= "info-label" id="label-retry" for="retry_password" hidden>Repeat Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input class="placeholder" id="retry_password" name="retry_password" type="password" disabled hidden placeholder="...">
            
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($_SESSION['anti_csrf_token'], ENT_QUOTES) ?>" required>

            <!-- VALUTARE SE TENERE O MENO, BARRA STRENGTH PASSWORD
            <meter id="strengthBar" min="0" max="4" low="2" high="3" optimum="4" value="0"></meter>
            <span id="strengthLabel"></span>
            <ul id="hints"></ul>
            -->

            <button type="submit" id="submit" name="TYPE" value="Login">Login</button>
        </form>

        <button>Recupera account</button>
        
        <div id="mode-container">
            <p id="auth-hint">Do not have an account?</p>
            <button id ="change-button">Register now</button>
        </div>
        
        <?php 
            if($error !== ""){ // all the possible error strings are constant strings
                echo "<p id=\"error-mess\" style=\"color: red; font-size: 18px; text-align: center;\">" . $error . "</p>";
                $error = "";
            }
        ?> 
        
        <p id="last_mode" hidden><?php 
            if(isset($_POST["TYPE"]) && $_POST["TYPE"] == "Register")
                echo "Register";
        ?></p>

    </div>
</body>
</html>

