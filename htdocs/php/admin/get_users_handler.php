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

[$page_size, $page_num] = get_pagination_parameters();

$substring = $_GET["substring"] ?? "";

$db = new DatabaseManager();

$users = $db->searchUsers($substring);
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