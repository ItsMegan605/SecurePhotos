<?php

require_once "php/database/DatabaseManager.php";
$db = new DatabaseManager(); 

try {
    $db->insertUser("Sebastiano", "Alberto", "Alberti@cool.com");
    //code...
} catch (\Throwable $th) {
    
}
header("Location: /index.php");
?>