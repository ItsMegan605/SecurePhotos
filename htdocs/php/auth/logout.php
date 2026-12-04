<?php 
require_once "../utility/session_utilities.php";

start_secure_session();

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

header("Location: ../../index.php"); // absolute
exit();
?>