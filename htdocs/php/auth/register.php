<?php

require_once "../database/DatabaseManager.php";
$db = new DatabaseManager(); 

$username = $_POST['username'];
$password = $_POST['password'];
$email = $_POST['email'];

$user = $db->insertUser($username, $password, $email);
header("Location: ../../index.php");

?>