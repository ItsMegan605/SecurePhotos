<?php 

require_once "../utility/session_utilities.php";
require_once "../utility/role_utilities.php";
require_once "../class/DatabaseManager.php";

const ALLOWED_EXTENSIONS = ["jpg", "jpeg", "png", "gif"];

start_secure_session();

if(!is_authenticated()){
    http_response_code(403);
    echo "Not authenticated.";
    exit;
}

$tmpName = $_FILES["photo"]["tmp_name"];

$fileExt = strtolower(pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION));

if (!in_array($fileExt, ALLOWED_EXTENSIONS)){
    http_response_code(400);
    echo "Forbidden extension.";
    exit;
}

$newFileName = bin2hex(random_bytes(16)) . "." . $fileExt;

//$db = new DatabaseManager(); 



if(move_uploaded_file($tmpName, __DIR__ . "/../../../uploads/" . $newFileName)){
    echo "Photo uploaded correctly!";
}else{
    http_response_code(500);
    echo "Upload failed";
}
?>