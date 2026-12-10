<?php 

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/token_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/pagination_utilities.php";
require_once __DIR__ . "/../class/UsersDatabaseManager.php";
require_once __DIR__ . "/../class/MailManager.php";


start_secure_session();

if(!has_role("ADMIN")){
    http_response_code(403);
    exit;
}

if(!csrf_tokens_are_valid()){
    $mailer = new MailManager($_SESSION["email"]);
    $mailer->sendWarningToAdmin(__FILE__);
    http_response_code(400);
    exit;
}else
    $token = generate_csrf_token();


$substring = is_GET_string("substring") ? $_GET["substring"] : "";

$substring_pattern = "/^[A-Za-z0-9_]{0,18}$/"; // same as username, but with lower character limit

if(!preg_match($substring_pattern,$substring)){
    http_response_code(400);
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

$db = new UsersDatabaseManager();

$users = $db->searchUsers($substring, $page_num, $page_size);
$total_rows  = $db->countUsers($substring);

if($users === null || $total_rows === null){ // errore del database
    http_response_code(500);
    exit;
}

// almeno 1 pagina, anche se non ci sono utenti
$total_pages = get_total_pages($total_rows["total"], $page_size);

header("Content-Type: application/json");
echo json_encode([
    "users"      => $users,
    "page"        => $page_num,
    "total_pages" => $total_pages,
    "token" => $token
]);

?>