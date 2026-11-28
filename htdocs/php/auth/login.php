<?php

require_once "../database/DatabaseManager.php";
$db = new DatabaseManager(); 

$username = $_POST['username'];
$password = $_POST['password'];

$user = $db->getUser($username);
if(password_verify($_POST["password"], $hash)){
    echo "authentication OK";
    //header("Location: photos.php");
}
else
    echo "authentication FAILED";

?>