<?php 

require_once "../utility/session_utilities.php";
require_once "../utility/validity_checks.php";
require_once "../class/DatabaseManager.php";


start_secure_session();

if(!has_role("ADMIN")){
    http_response_code(403);
    echo "Forbidden.";
    exit;
}

$pattern = "/^[A-Za-z0-9_]{5,18}$/";
$roles = ["NORMAL", "PRIVILEGED"];

if(!is_POST_string("username") || !preg_match($pattern, $_POST["username"])){
    http_response_code(400);
    echo "Invalid username.";
    exit;
}

if(!is_POST_string("role")  || !in_array($_POST["role"], $roles)){
    http_response_code(400);
    echo "Invalid role.";
    exit;
}


$username = $_POST["username"];
$role = $_POST["role"];

if($username == $_SESSION["username"]){
    http_response_code(403);
    echo "Admin can't change his/her own role.";
    exit;
}

$db = new DatabaseManager();

if($db->changeRole($role, $username)){
    echo "User role changed successfully.";
}else{
    echo "Error occurred while changing user role.";
}

?>