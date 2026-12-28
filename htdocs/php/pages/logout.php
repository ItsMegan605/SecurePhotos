<?php 
$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/LogManager.php";

start_secure_session(); // session timeout could perform logout here

$email = $_SESSION["email"] ?? null;

clear_session();

$log = new LogManager("logout");

if($email !== null)
    $log->info("Logout completed successfully by user", ["email" => $email]);
else
    $log->warning("Logout attempted without previous authentication");

header("Location: /index.php");
exit();
?>