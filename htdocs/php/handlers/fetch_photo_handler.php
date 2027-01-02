<?php
$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/log_utilities.php";
require_once $utility_folder . "/user_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/ImagesDatabaseManager.php";
require_once $class_folder . "/LogManager.php";

const MIME = [
    "jpg"=>"image/jpeg", "jpeg"=>"image/jpeg", "jfif"=>"image/jpeg",
    "png"=>"image/png", "gif"=>"image/gif", "bmp"=>"image/bmp",
    "webp"=>"image/webp", "ico"=>"image/x-icon"
];

start_secure_session();
$log = new LogManager("fetch_photo_handler");

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    http_response_code(403); 
    exit;
}

if(!is_GET_string("id") || !is_valid_photo_id($_GET["id"])){ 
    log_bad_photo_id($log);
    http_response_code(400);
    exit;
}

$image_id = $_GET["id"];

$db = new ImagesDatabaseManager();

$image_info = $db->getPhotoInfo($image_id);

if(is_null($image_info)){ // image does not exist
    $log->warning("Photo not found", ["photo_id"=>$image_id]);
    http_response_code(404); 
    exit;
}

// the role is read only when the photo is premium
if($image_info['premium'] && !in_array(get_role(), ["PRIVILEGED", "ADMIN"], true)){ // user has no privileges
    $log->warning("Unprivileged user requested privileged content", ["photo_id"=>$image_id]);
    http_response_code(403); 
    exit;
}

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

$image_path = $uploads_folder . $image_id;

if(!is_file($image_path)){ // database and file system are not in sync
    $log->error("Photo is missing from the file system", ["photo_id"=>$image_id]);
    http_response_code(404);
    exit;
}

$image_type = pathinfo($image_id, PATHINFO_EXTENSION);
header("Content-Type: " . MIME[strtolower($image_type)]);
header("Content-Length: " . filesize($image_path));

session_write_close(); // session becomes read only, as all controls have been passed
// another image can now be requested instead of waiting for this to complete

readfile($image_path); 
exit;

?>