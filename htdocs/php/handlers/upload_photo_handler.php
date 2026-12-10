<?php 

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../utility/token_utilities.php";
require_once __DIR__ . "/../class/ImagesDatabaseManager.php";

const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "gif"];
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
    http_response_code(403);
    echo "Not authenticated.";
    exit;
}

if(!csrf_tokens_are_valid()){
    http_response_code(400);
    sendResponse("Invalid request", generate_csrf_token());
    exit;
}else
    $token = generate_csrf_token();

$description = (is_POST_string("description")) ? $_POST["description"] : null;

if($description !== null && mb_strlen($description) > MAX_DESCRIPTION_SIZE){
    http_response_code(400);
    sendResponse("Description is too long.", $token);
    exit;
}

if(is_POST_string("privilege") && $_POST["privilege"] === "PRIVILEGED") 
    $premium = 1;
else
    $premium = 0;

if($premium && has_role("NORMAL")){
    http_response_code(403);
    sendResponse("You can't upload premium images.", $token);
    exit;
}


if(!isset($_FILES["photo"]) || !is_string($_FILES["photo"]["name"]) || $_FILES["photo"]["error"] !== UPLOAD_ERR_OK){
    http_response_code(400);
    sendResponse("Invalid parameters.", $token);
    exit;
}

$tmpName = $_FILES["photo"]["tmp_name"];
$file_size = $_FILES["photo"]["size"];

$fileExt = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));


/* DA valutare
//mi suggerisce questo sempre pe ril contenuto come si era detto 
//quindi ci sta non serve sta cosa 
$info = getimagesize($tmpName);   // false se non è un'immagine
if($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)){
    http_response_code(400);
    echo "Not a valid image.";
    exit;
}
*/

if (!in_array($fileExt, ALLOWED_EXTENSIONS)){
    http_response_code(400);
    sendResponse("Forbidden extension", $token);
    exit;
}

if ($file_size <= 0 || $file_size > MAX_FILE_SIZE) {
    http_response_code(400);
    sendResponse("Invalid image size.", $token);
    exit;
}

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

if (!is_dir($uploads_folder) && !mkdir($uploads_folder, 0755)) {
    http_response_code(500);
    sendResponse("Upload failed.", $token);
    exit;
    
}

$file_id = "";
$path = "";
$can_create = false;

for($i = 0; $i < NUM_TRIES; $i++){ 

    $file_id = bin2hex(random_bytes(16)) . "." . $fileExt;
    
    $path = $uploads_folder . $file_id;
    
    if(!is_file($path)){
        $can_create = true;
        break;
    }
}

if(!$can_create){
    http_response_code(500);
    sendResponse("Upload failed.", $token);
    exit;
}

$db = new ImagesDatabaseManager(); 

$moved = move_uploaded_file($tmpName, $path);

if($moved)
    $inserted = $db->insertPhoto($file_id, $_SESSION["username"], $description, $premium, $file_size);
else
    $inserted = "FAIL";

if($inserted === "OK"){
    sendResponse("Photo uploaded correctly!", $token);
}else{
    if($moved) 
        unlink($path);
    http_response_code($inserted === "FULL" ? 400 : 500);
    $response = ($inserted === "FULL") ? "Image size exceeds residual memory limit" : "Upload failed";
    sendResponse($response, $token);
}
?>