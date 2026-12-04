<?php

require "../utility/session_utilities.php";

start_secure_session();
echo "menu principale<br>";

if(!isset($_SESSION["username"])){
    header("Location: /index.php");
    exit;
}

echo "Sei loggato, e bravo!";


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>

<a href="../auth/logout.php">Fai il logout</a>
    
</body>
</html>