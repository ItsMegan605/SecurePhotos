<?php

require_once __DIR__ . "/validity_checks.php";
const MAX_PAGE_SIZE = 50;
const DEFAULT_PAGE_SIZE = "10";

function get_pagination_parameters(){
    
    $page_size = (is_GET_string("page_size")) ? $_GET["page_size"] : DEFAULT_PAGE_SIZE;
    $page_num  = (is_GET_string("page_num")) ? $_GET["page_num"] : "1";

    // ctype_digit accetta solo cifre: esclude negativi, decimali ("1.5") e notazione esponenziale ("1e3")
    if(!ctype_digit($page_num) || !ctype_digit($page_size)){
        http_response_code(400);
        exit;
    }

    $page_size = (int)$page_size;
    $page_num  = (int)$page_num;

    // le pagine partono da 1, page_size tra 1 e MAX_PAGE_SIZE
    if($page_size < 1 || $page_size > MAX_PAGE_SIZE || $page_num < 1){
        http_response_code(400);
        exit;
    }

    return [$page_num, $page_size];
}

function get_total_pages($total_rows, $page_size){
    return max(1, (int)ceil($total_rows / $page_size));
}

?>