<?php 

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/token_utilities.php";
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

header("Content-Type: application/json");

if(!csrf_tokens_are_valid()){
    $log->warning("Invalid csrf tokens");
    http_response_code(400);
    echo json_encode(["token" => generate_csrf_token()]);
    exit;
}else
    $token = generate_csrf_token();


$substring = is_GET_string("substring") ? $_GET["substring"] : "";

$substring_pattern = "/^[A-Za-z0-9_]{0,18}\z/"; // same as username; \z (non $) perché $ accetterebbe un \n finale

if(!preg_match($substring_pattern,$substring)){
    $log->warning("Invalid substring", ["substring" => $substring]);
    http_response_code(400);
    echo json_encode(["token" => $token]);
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

if(is_null($page_num) || is_null($page_size)){
    http_response_code(400);
    echo json_encode(["token" => $token]);
    exit;
}

$db = new UsersDatabaseManager();

$users = $db->searchUsers($substring, $page_num, $page_size);
$total_rows  = $db->countUsers($substring);

if($users === null || $total_rows === null){ // errore del database
    http_response_code(500);
    echo json_encode(["token" => $token]);
    exit;
}

// almeno 1 pagina, anche se non ci sono utenti
$total_pages = get_total_pages($total_rows["total"], $page_size);

echo json_encode([
    "users"      => $users,
    "page"        => $page_num,
    "total_pages" => $total_pages,
    "token" => $token
]);

?>