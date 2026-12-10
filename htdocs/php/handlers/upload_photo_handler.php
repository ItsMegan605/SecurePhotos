<?php 

require_once __DIR__ . "/../utility/session_utilities.php";
require_once __DIR__ . "/../utility/validity_checks.php";
require_once __DIR__ . "/../class/ImagesDatabaseManager.php";

const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "gif"];
const MAX_FILE_SIZE = 2 * 1024 * 1024;

start_secure_session();

if(!is_authenticated()){
    http_response_code(403);
    echo "Not authenticated.";
    exit;
}

$description = $_POST["description"] ?? null;

if(is_POST_string("privilege") && $_POST["privilege"] === "PRIVILEGED") 
    $premium = 1;
else
    $premium = 0;

if($premium && has_role("NORMAL")){
    http_response_code(500);
    echo "You can't upload premium images.";
    exit;
}


$tmpName = $_FILES["photo"]["tmp_name"];

$fileExt = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));

if (!in_array($fileExt, ALLOWED_EXTENSIONS)){
    http_response_code(400);
    echo "Forbidden extension.";
    exit;
}

if ($_FILES["photo"]["size"] > MAX_FILE_SIZE) {
    http_response_code(400);
    echo "Max image size exceeded.";
    exit;
}

$file_id = bin2hex(random_bytes(16)) . "." . $fileExt;

$db = new ImagesDatabaseManager(); 

$inserted = $db->insertPhoto($file_id, $_SESSION["username"], $description, $premium);

$uploads_folder = dirname($_SERVER['DOCUMENT_ROOT']) . "/uploads/";

if (!is_dir($uploads_folder)) {
    mkdir($uploads_folder, 0755);
}

if($inserted && move_uploaded_file($tmpName, $uploads_folder . $file_id)){
    echo "Photo uploaded correctly!";
}else{
    http_response_code(500);
    echo "Upload failed";
}
?>