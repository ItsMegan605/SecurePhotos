<?php 

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/token_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/log_utilities.php";

require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/LogManager.php";

function sendResponse($string, $token = NULL){
    header("Content-Type: application/json");
    $response = [];
    
    $response["outcome"] = $string;
    
    if(!is_null($token))
        $response["token"] = $token;

    echo json_encode($response);
}

start_secure_session();

if(!has_role("ADMIN")){
    log_admin_resource_request(__FILE__);
    http_response_code(403);
    sendResponse("Forbidden");
    exit;
}

$log = new LogManager("change_role_handler");

$log->info("Role change request received from", fill_user_info());

if(!csrf_tokens_are_valid()){  
    $log->warning("Invalid csrf tokens", fill_user_info(true));
    http_response_code(400);
    sendResponse("Invalid Request", generate_csrf_token());
    exit;
}else
    $token = generate_csrf_token();

$roles = ["NORMAL", "PRIVILEGED"];

if(!is_POST_string("username") || !is_valid_username($_POST["username"])){
    log_bad_role_change($log, "username");
    http_response_code(400);
    sendResponse("Invalid Username", $token);
    exit;
}

if(!is_POST_string("role")  || !in_array($_POST["role"], $roles)){
    log_bad_role_change($log, "role");
    http_response_code(400);
    sendResponse("Invalid role.", $token);
    exit;
}

$username = $_POST["username"];
$role = $_POST["role"];

if($username === $_SESSION["username"]){
    $log->warning("Admin self-role change", fill_user_info());
    http_response_code(403);
    sendResponse("Admin can't change his/her own role.", $token);
    exit;
}

log_role_change_request($log);

$db = new UsersDatabaseManager();

$outcome = "";
$result = $db->changeRole($role, $username);

if($result === null){
    http_response_code(500);
    $outcome = "Error occurred while changing user role.";
}elseif($result === false){
    $log->warning("Role change failed", fill_user_info(true));
    http_response_code(404);
    $outcome = "User not found or role not changeable.";
}else{
    $log->info("Role change successful", fill_user_info(true));
    $outcome = "User role changed successfully.";
}

sendResponse($outcome, $token);
?>