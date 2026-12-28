<?php

$class_folder = __DIR__ . "/../class";

require_once $class_folder . "/UsersDatabaseManager.php";

/**
 * Identifiers of the account whose password is being changed, always taken from the session (never from the request).
 * 
 * @return array [username, email], empty strings if unknown.
 */
function get_account_identifiers(){ 

    if(is_authenticated())
        return [$_SESSION["username"], $_SESSION["email"]];

    if(!isset($_SESSION["recovery_email"]))
        return ["", ""];

    return [$_SESSION["recovery_username"], $_SESSION["recovery_email"]];
}


function get_role(){ 
    $db = new UsersDatabaseManager();
    $user = $db->getUser($_SESSION["email"]);
    return ($user) ? $user["role"] : "NORMAL"; // if error occurs, user is considered without priviledges
}

?>