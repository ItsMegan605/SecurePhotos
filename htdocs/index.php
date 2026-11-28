<?php 
echo "ciao da PHP";
?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Photos</title>
    <link rel="stylesheet" href="css/style.css">
    
    <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/core@3/dist/zxcvbn-ts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/language-common@3/dist/zxcvbn-ts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@zxcvbn-ts/language-en@3/dist/zxcvbn-ts.js"></script>
    
    <script src="js/index.js"></script>
</head>
<body>
    <h1>
    <img src="logo.png" alt="SecurePhotos" class="logo">
    </h1>
    <h2>Welcome to our beautiful website</h2>
    <h3>Login in to our service</h3>

    <div id="form-background">
        <form id="auth_form" action="./php/auth/register.php" method="POST">
            <!-- AGGIUNGERE INPUT NASCOSTO PER PREVENIRE DRIVE BY -->
            <label for="username">Username:</label>
            <input id="username" name="username" type="text" pattern="^[A-Z0-9a-z_]{5,18}$" required placeholder="Gianni">
            
            <label for="email">Email:</label>
            <input id="email" name="email" type="email"
            pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
            required placeholder="gianni@pancakes.com">

            <label for="password">Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input id="password" name="password" type="password"  required placeholder="SecurePassword1!">
            
            <label for="retry_password">Ripeti Password:</label>
            <!-- CONTROLLARE REGEXP, METTERE VALUTATORE FORZA PASSWIORD -->
            <input id="retry_password" name="retry_password" type="password"  required placeholder="...">
            
            <!-- VALUTARE SE TENERE O MENO, BARRA STRENGTH PASSWORD -->
            <meter id="strengthBar" min="0" max="4" low="2" high="3" optimum="4" value="0"></meter>
            <span id="strengthLabel"></span>
            <ul id="hints"></ul>

            <input type="submit" id="submit" value="Register">
        </form>
    </div>


</body>
</html>



    

