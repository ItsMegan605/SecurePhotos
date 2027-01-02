<?php 
$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/pagination_utilities.php";
require_once $utility_folder . "/log_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/ImagesDatabaseManager.php";
require_once $class_folder . "/LogManager.php";

start_secure_session();

$log = new LogManager("browse_photo_handler");

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    http_response_code(403); 
    exit;
}

[$page_num, $page_size] = get_pagination_parameters();

if(is_null($page_num) || is_null($page_size)){
    $log->warning("Paging error");
    http_response_code(400);
    exit;
}

$premium = in_array(get_role(), ["PRIVILEGED", "ADMIN"], true);

$db = new ImagesDatabaseManager();
$photos = $db->getPhotos($page_num, $page_size, $premium);
$total_rows  = $db->countPhotos($premium);

if($photos === null || $total_rows === null){ //database error
    http_response_code(500);
    exit;
}

//at least one page, even without photos
$total_pages = get_total_pages($total_rows["total"], $page_size);

header("Content-Type: application/json");
echo json_encode([
    "photos"      => $photos,
    "page"        => $page_num,
    "total_pages" => $total_pages
]);
exit;

?>