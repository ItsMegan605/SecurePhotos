<?php 

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/pagination_utilities.php";
require_once __DIR__ . "/../class/ImagesDatabaseManager.php";
require_once __DIR__ . "/../class/LogManager.php";
require_once __DIR__ . "/../utility/log_utilities.php";

start_secure_session();

$log = new LogManager("send_photo_handler");

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    http_response_code(403); // chiedere
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

if(is_null($page_num) || is_null($page_size)){
    $log->warning("Paging error");
    http_response_code(400);
    exit;
}

//0 è user normale, 1 è premium
$premium = !has_role("NORMAL");

$db = new ImagesDatabaseManager();
$photos = $db->getPhotos($page_num, $page_size, $premium);
$total_rows  = $db->countPhotos($premium);

if($photos === null || $total_rows === null){ // errore del database
    $log->error("Database error",["user" => $_SESSION["username"]]);
    http_response_code(500);
    exit;
}

// almeno 1 pagina, anche se non ci sono foto
$total_pages = get_total_pages($total_rows["total"], $page_size);

header("Content-Type: application/json");
echo json_encode([
    "photos"      => $photos,
    "page"        => $page_num,
    "total_pages" => $total_pages
]);
exit;

?> 