<?php 

require_once "../utility/session_utilities.php";
require_once "../utility/validity_checks.php";
require_once "../utility/pagination_utilities.php";
require_once "../class/DatabaseManager.php";


start_secure_session();

if(!has_role("ADMIN")){
    http_response_code(403);
    include "../info/error.php";
    exit;
}

$substring = is_GET_string("substring") ? $_GET["substring"] : "";

$substring_pattern = "/^[A-Za-z0-9_]{0,18}$/"; // same as username, but with lower character limit

if(!preg_match($substring_pattern,$substring)){
    http_response_code(400);
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

$db = new DatabaseManager();

$users = $db->searchUsers($substring, $page_num, $page_size);
$total_rows  = $db->countUsers();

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
    "total_pages" => $total_pages
]);

?>