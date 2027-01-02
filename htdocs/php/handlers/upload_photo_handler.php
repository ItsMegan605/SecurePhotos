<?php 

$utility_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/utility";
require_once $utility_folder . "/session_utilities.php";
require_once $utility_folder . "/validity_checks.php";
require_once $utility_folder . "/token_utilities.php";
require_once $utility_folder . "/log_utilities.php";

$class_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/private/class";
require_once $class_folder . "/ImagesDatabaseManager.php";
require_once $class_folder . "/LogManager.php";


const ALLOWED_TYPES = [ "jpg"  => IMAGETYPE_JPEG, "jpeg" => IMAGETYPE_JPEG, "jfif" => IMAGETYPE_JPEG, "png"  => IMAGETYPE_PNG, 
                        "gif"  => IMAGETYPE_GIF, "bmp"  => IMAGETYPE_BMP, "webp" => IMAGETYPE_WEBP, "ico"  => IMAGETYPE_ICO ];
const MAX_DESCRIPTION_SIZE = 500;
const MAX_FILE_SIZE = 2 * 1024 * 1024;
const NUM_TRIES = 5;

function sendResponse($string, $token = NULL){
    header("Content-Type: application/json");
    $response = [];
    
    $response["outcome"] = $string;
    
    if(!is_null($token))
        $response["token"] = $token;

    echo json_encode($response);
}

start_secure_session();

if(!is_authenticated()){
    log_no_auth_request(__FILE__);
    http_response_code(403);
    sendResponse("Not authenticated.");
    exit;
}

$log = new LogManager("upload_photo_handler");

if(empty($_POST)){ // too large uploads flush the entire $_POST array
    $length = (int)($_SERVER["CONTENT_LENGTH"] ?? 0); // user declared size
    $too_large = $length > MAX_FILE_SIZE;

    $log->warning("Empty POST", ["content_length" => $length, "too_large" => $too_large]);
    http_response_code($too_large ? 413 : 400); // 413: "file too large" http response
    sendResponse($too_large ? "File too large." : "Invalid request", generate_csrf_token());
    exit;
}

if(!csrf_tokens_are_valid()){
    $log->warning("Invalid csrf tokens");
    http_response_code(400);
    sendResponse("Invalid request", generate_csrf_token());
    exit;
}else
    $token = generate_csrf_token();

// description is optional (the client omits it when empty), but if present it must be a valid UTF-8 string
if(!isset($_POST["description"]))
    $description = null;
elseif(!is_POST_string("description") || !mb_check_encoding($_POST["description"], "UTF-8")){
    log_bad_upload_field($log, "description");
    http_response_code(400);
    sendResponse("Invalid description.", $token);
    exit;
}else
    $description = $_POST["description"];

if($description !== null && mb_strlen($description) > MAX_DESCRIPTION_SIZE){
    log_bad_img_description($log, mb_strlen($description));
    http_response_code(400);
    sendResponse("Description is too long.", $token);
    exit;
}

$privileges = ["NORMAL" => 0, "PRIVILEGED" => 1];

if(!isset($_POST["privilege"]))
    $premium = 0; // missing field: normal photo
elseif(!is_POST_string("privilege") || !array_key_exists($_POST["privilege"], $privileges)){
    log_bad_upload_field($log, "privilege");
    http_response_code(400);
    sendResponse("Invalid privilege.", $token);
    exit;
}else
    $premium = $privileges[$_POST["privilege"]];

if($premium && has_role("NORMAL")){
    
    $log->warning("Unprivileged user attempted privileged upload");
    http_response_code(403);
    sendResponse("You can't upload premium images.", $token);
    exit;
}

if(!isset($_FILES["photo"]) || !is_string($_FILES["photo"]["name"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK){
    log_bad_file_upload($log);
    http_response_code(400);
    sendResponse("Invalid upload.", $token);
    exit;
}

$tmpName = $_FILES["photo"]["tmp_name"];
$file_size = $_FILES["photo"]["size"];

$fileExt = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));

if (!array_key_exists($fileExt, ALLOWED_TYPES)){
    log_bad_file_extension($log,$fileExt);
    http_response_code(400);
    sendResponse("Forbidden extension", $token);
    exit;
}

if ($file_size <= 0 || $file_size > MAX_FILE_SIZE) {
    log_bad_file_size($log,$file_size);
    http_response_code(400);
    sendResponse("Invalid image size.", $token);
    exit;
}

//false if not an image. type and extension must match
$info = getimagesize($tmpName);
if($info === false || $info[2] !== ALLOWED_TYPES[$fileExt]){
    log_bad_file_content($log, $info);
    http_response_code(400);
    sendResponse("Not a valid image.", $token);
    exit;
}

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

if (!is_dir($uploads_folder) && !mkdir($uploads_folder, 0755)) {
    $log->error("Uploads directory creation failed");
    http_response_code(500);
    sendResponse("Upload failed.", $token);
    exit;
}

$file_id = "";
$path = "";
$can_create = false;

// handles rare name collisions
for($i = 0; $i < NUM_TRIES; $i++){ 

    $file_id = bin2hex(random_bytes(16)) . "." . $fileExt;
    
    $path = $uploads_folder . $file_id;
    
    if(!is_file($path)){
        $can_create = true;
        break;
    }
}

if(!$can_create){
    $log->error("Couldn't pick a file name");
    http_response_code(500);
    sendResponse("Upload failed.", $token);
    exit;
}

$db = new ImagesDatabaseManager(); 

$moved = move_uploaded_file($tmpName, $path);

if($moved)
    $inserted = $db->insertPhoto($file_id, $_SESSION["username"], $description, $premium, $file_size);
else{
    $log->error("Couldn't move file to destination", ["name" => $tmpName, "destination" => $path]);
    $inserted = "FAIL";
}

if($inserted === "OK"){
    log_successful_file_upload($log, $file_id, $premium);
    sendResponse("Photo uploaded correctly!", $token);
}else{
    if($moved) 
        unlink($path);
    log_failed_file_upload($log,$inserted);
    http_response_code($inserted === "FULL" ? 400 : 500);
    $response = ($inserted === "FULL") ? "Image size exceeds residual memory limit" : "Upload failed";
    sendResponse($response, $token);
}
?>