<?php 

require_once "../utility/session_utilities.php";
require_once "../utility/role_utilities.php";
require_once "../utility/pagination_utilities.php";
require_once "../class/DatabaseManager.php";

const MAX_PAGE_SIZE = 100;

start_secure_session();

if(!is_authenticated()){
    http_response_code(403); // chiedere
    exit;
}

[$page_size, $page_num] = get_pagination_parameters();

//0 è user normale, 1 è premium
$premium = !has_role("NORMAL");

$db = new DatabaseManager();
$photos = $db->getPhotos($page_size, $page_num, $premium);
$total_rows  = $db->countPhotos($premium);

if($photos === null || $total_rows === null){ // errore del database
    http_response_code(500);
    exit;
}

// almeno 1 pagina, anche se non ci sono foto
$total_pages = get_total_pages($total_rows, $page_size);

header("Content-Type: application/json");
echo json_encode([
    "photos"      => $photos,
    "page"        => $page_num,
    "total_pages" => $total_pages
]);
exit;

?> 