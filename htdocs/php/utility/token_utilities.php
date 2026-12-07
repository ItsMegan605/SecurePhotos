<?php

// csrf tokens
function generate_csrf_token() {
    $_SESSION['anti_csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_tokens_are_present(){
    return (isset($_SESSION['anti_csrf_token']) && isset($_POST["anti_csrf_token"]));
}

function csrf_tokens_are_equals(){
    return hash_equals($_SESSION['anti_csrf_token'], $_POST["anti_csrf_token"]);
}

function unset_csrf_token() {
    unset($_SESSION['anti_csrf_token']);
}

?>