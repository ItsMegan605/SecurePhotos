<?php

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../class/ImagesDatabaseManager.php";

const MAX_PHOTO_ID_LEN = 40;

start_secure_session();

if(!is_authenticated()){
    http_response_code(403); 
    exit;
}

if(!is_GET_string("id") || strlen($_GET["id"]) > MAX_PHOTO_ID_LEN){ // invalid inputs
    http_response_code(400); 
    exit;
}

if(!preg_match('/^[0-9a-f]{32}\.(jpg|jpeg|png|gif)$/i', $_GET["id"])){ // id is not lowercase hexadecimal plus extension
    http_response_code(400);
    exit;
}

$image_id = $_GET["id"];

$db = new ImagesDatabaseManager();

$image_info = $db->getPhotoInfo($image_id);

if(is_null($image_info)){ // image does not exist
    http_response_code(404); 
    exit;
}

if(has_role("NORMAL") && $image_info['premium']){ // user has no privileges
    http_response_code(403); 
    exit;
}

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

$image_path = $uploads_folder . $image_id;
if(!is_file($image_path)){ // database and file system are not in sync
    $db->deletePhoto($image_id);
    http_response_code(404);
    exit;
}

$image_type = pathinfo($image_id, PATHINFO_EXTENSION);

header("Content-Type: image/" . $image_type);
header("Content-Length: " . filesize($image_path));
readfile($image_path); 
exit;

?>
