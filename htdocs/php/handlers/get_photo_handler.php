<?php

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/log_utilities.php";
require_once __DIR__ . "/../class/ImagesDatabaseManager.php";
require_once __DIR__ . "/../class/LogManager.php";


const MAX_PHOTO_ID_LEN = 40;

start_secure_session();
$log = new LogManager("get_photo_handler");

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    http_response_code(403); 
    exit;
}

if(!is_GET_string("id") || strlen($_GET["id"]) > MAX_PHOTO_ID_LEN || !preg_match(PHOTO_ID_PATTERN, $_GET["id"])){ 
    log_bad_photo_id($_GET["id"] ?? null);
    http_response_code(400);
    exit;
}

$image_id = $_GET["id"];

$db = new ImagesDatabaseManager();

$image_info = $db->getPhotoInfo($image_id);

if(is_null($image_info)){ // image does not exist
    $log->warning("Photo not found", ["photo_id"=>$image_id, "user"=>$_SESSION['username']]);
    http_response_code(404); 
    exit;
}

if(has_role("NORMAL") && $image_info['premium']){ // user has no privileges
    $log->warning("NORMAL user not authorized", ["photo_id"=>$image_id, "user"=>$_SESSION['username']]);
    http_response_code(403); 
    exit;
}

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

$image_path = $uploads_folder . $image_id;
if(!is_file($image_path)){ // database and file system are not in sync
    $outcome = $db->deletePhoto($image_id); //TODO: controlla deletePhoto log
    $log->error("Photo is missing from the file system", ["photo_id"=>$image_id, "delete_outcome"=>$outcome]);
    http_response_code(404);
    exit;
}

$image_type = pathinfo($image_id, PATHINFO_EXTENSION);

header("Content-Type: image/" . $image_type);
header("Content-Length: " . filesize($image_path));
readfile($image_path); 
exit;

?>
