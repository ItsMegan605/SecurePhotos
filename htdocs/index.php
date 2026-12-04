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
    if( isset($_POST["TYPE"]) && csrf_tokens_are_present()){

        if(csrf_tokens_are_equals()){
            $error = authenticate();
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
    <h1>
    <img src="/Assets/logo.png" alt="SecurePhotosLogo" class="logo">
    </h1>
    <h2>Welcome to our beautiful website</h2>
    <h3>Login in to our service</h3>

    <div id="form-background">
        <form id="auth_form" action="index.php" method="POST">
            <!-- AGGIUNGERE INPUT NASCOSTO PER PREVENIRE DRIVE BY -->
            <label for="username">Username:</label>
            <input id="username" name="username" type="text" pattern="^[A-Z0-9a-z_]{5,18}$" required placeholder="Gianni">
            
            <label id="label-email" for="email" hidden>Email:</label>
            <input id="email" name="email" type="email"
            pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$"
            hidden placeholder="gianni@pancakes.com">

            <label for="password">Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input id="password" name="password" type="password"  required placeholder="SecurePassword1!">
            
            <label id="label-retry" for="retry_password" hidden>Repeat Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input id="retry_password" name="retry_password" type="password" disabled hidden placeholder="...">
            
            <input name="anti_csrf_token" type="hidden" value="<?= htmlspecialchars($_SESSION['anti_csrf_token'], ENT_QUOTES) ?>" required>

            <!-- VALUTARE SE TENERE O MENO, BARRA STRENGTH PASSWORD
            <meter id="strengthBar" min="0" max="4" low="2" high="3" optimum="4" value="0"></meter>
            <span id="strengthLabel"></span>
            <ul id="hints"></ul>
            -->

            <input type="submit" id="submit" name="TYPE" value="Login">
        </form>
        <p id="auth-hint" class="auth-hint">Do not have an account? Register now!</p>
        <button id ="change-button"> Register </button>
        <?php 
            if($error !== ""){
                echo "<p id=\"error-mess\" style=\"color: red; font-size: 18px; text-align: center;\">" . $error . "</p>";
                $error = "";
            }
        ?>        
    </div>
</body>
</html>

