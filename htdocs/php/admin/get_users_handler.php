<?php 

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/pagination_utilities.php";
require_once $utility_folder . "/log_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/UsersDatabaseManager.php";


start_secure_session();

if(!is_authenticated() || !has_role("ADMIN")){
    log_admin_resource_request(__FILE__);
    http_response_code(403);
    exit;
}

$log = new LogManager("get_user_handler");
$log->info("Get users by username substring");

header("Content-Type: application/json"); // every response from here on is a json

if(!isset($_GET["substring"]))
    $substring = "";
elseif(is_GET_string("substring"))
    $substring = $_GET["substring"];
else{
    $log->warning("Invalid substring type", ["type" => gettype($_GET["substring"])]);
    http_response_code(400);
    exit;
}

$substring_pattern = "/^[A-Za-z0-9_]{0,18}\z/"; // \z because "$" accepts a final newline

if(!preg_match($substring_pattern, $substring)){
    $log->warning("Invalid substring", ["substring" => $substring]);
    http_response_code(400);
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

if(is_null($page_num) || is_null($page_size)){
    http_response_code(400);
    exit;
}

$db = new UsersDatabaseManager();

$users = $db->searchUsers($substring, $page_num, $page_size);
$total_rows  = $db->countUsers($substring);

if($users === null || $total_rows === null){ // database error
    http_response_code(500);
    exit;
}

// returns at least one page, even if there are no users
$total_pages = get_total_pages($total_rows["total"], $page_size);

echo json_encode([
    "users"      => $users,
    "page"        => $page_num,
    "total_pages" => $total_pages,
]);

?>