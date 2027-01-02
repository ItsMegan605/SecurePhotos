<?php 

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/log_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/UsersDatabaseManager.php";
require_once $class_folder . "/LogManager.php";

function sendResponse($string, $token = NULL){
    header("Content-Type: application/json");
    $response = [];
    
    $response["outcome"] = $string;
    
    if(!is_null($token))
        $response["token"] = $token;

    echo json_encode($response);
}

start_secure_session();

if(!is_authenticated() || !has_role("ADMIN")){
    log_admin_resource_request(__FILE__);
    http_response_code(403);
    sendResponse("Forbidden");
    exit;
}

$log = new LogManager("change_role_handler");

$log->info("Role change request received from");

if(!csrf_tokens_are_valid()){  
    $log->warning("Invalid csrf tokens");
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

if(!is_POST_string("role")  || !in_array($_POST["role"], $roles, true)){
    log_bad_role_change($log, "role");
    http_response_code(400);
    sendResponse("Invalid role.", $token);
    exit;
}

$username = $_POST["username"];
$role = $_POST["role"];

if(strcasecmp($username, $_SESSION["username"]) === 0){ // case insensitive comparison
    $log->warning("Admin self-role change");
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
    $log->warning("Role change failed");
    http_response_code(404);
    $outcome = "User not found or role not changeable.";
}else{
    $log->info("Role change successful");
    $outcome = "User role changed successfully.";
}

sendResponse($outcome, $token);
?>