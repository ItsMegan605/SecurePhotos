<?php
const MAX_PAGE_SIZE = 100;

function get_pagination_parameters(){
    if(!isset($_GET["page_size"]) || !isset($_GET["page_num"])){
        http_response_code(400);
        exit;
    }

    // ctype_digit accetta solo cifre: esclude negativi, decimali ("1.5") e notazione esponenziale ("1e3")
    if(!ctype_digit($_GET["page_size"]) || !ctype_digit($_GET["page_num"])){
        http_response_code(400);
        exit;
    }

    $page_size = (int)$_GET["page_size"];
    $page_num  = (int)$_GET["page_num"];

    // le pagine partono da 1, page_size tra 1 e MAX_PAGE_SIZE
    if($page_size < 1 || $page_size > MAX_PAGE_SIZE || $page_num < 1){
        http_response_code(400);
        exit;
    }

    return [$page_size, $page_num];
}

function get_total_pages($total_rows, $page_size){
    return max(1, (int)ceil($total_rows / $page_size));
}

?>