<?php 
$utility_folder = __DIR__ . "/../utility";
require_once $utility_folder . "/session_utilities.php";

$class_folder = __DIR__ . "/../class";
require_once $class_folder . "/LogManager.php";

start_secure_session();
$email = $_SESSION["email"] ?? null;

/* evita il controllo del timeout. la logica è la stessa. attenti a cookie_secure 
session_start([
    "cookie_secure"   => true, 
    "cookie_httponly" => true,   
    "use_only_cookies" => true,
    "use_strict_mode" => true, 
    "cookie_samesite"=> "strict",
]);
*/

clear_session();

$log = new LogManager("logout");

if($email !== null)
    $log->info("Logout completed successfully by user", ["email"=> $email]);
else
    $log->warning("Logout attempted without previous authentication");

header("Location: /index.php"); // absolute
exit();
?>