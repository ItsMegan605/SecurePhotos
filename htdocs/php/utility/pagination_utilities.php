<?php

require_once __DIR__ . "/validity_checks.php";

$class_folder = __DIR__ . "/../class";

require_once $class_folder . "/LogManager.php";

const MAX_PAGE_SIZE = 50;
const DEFAULT_PAGE_SIZE = "10";


function extract_pagination_params(LogManager $log){
    
    $context = [];
    
    if(is_GET_string("page_num"))
        $page_num = $_GET["page_num"];
    elseif(!isset($_GET["page_num"]))
        $page_num = "1";
    else{
        $context["page_num_type"] = gettype($_GET["page_num"]);
        $page_num = null;
    }   

    if(is_GET_string("page_size"))
        $page_size = $_GET["page_size"];
    elseif(!isset($_GET["page_size"]))
        $page_size = DEFAULT_PAGE_SIZE;
    else{
        $context["page_size_type"] = gettype($_GET["page_size"]);
        $page_size = null;  
    }

    if(isset($context["page_num_type"]) || isset($context["page_size_type"]))
        $log->warning("Invalid pagination parameters type", $context);

    return [$page_num, $page_size];
}

function get_pagination_parameters(){

    $log = new LogManager("pagination");
    
    [$page_num, $page_size] = extract_pagination_params($log);

    if(is_null($page_num) || is_null($page_size))
        return [null, null];
    

    // ctype_digit accetta solo cifre: esclude negativi, decimali ("1.5") e notazione esponenziale ("1e3")

    if(!ctype_digit($page_num) || strlen($page_num) > 15 || !ctype_digit($page_size) || strlen($page_size) > 2){ // cosa cambia da filter var con FILTER_VALIDATE_INT
        $log->warning("Invalid inputs",["page_num" => $page_num, "page_size" => $page_size]);
        return [null, null];
    }

    $page_size = (int)$page_size;
    $page_num  = (int)$page_num;

    // le pagine partono da 1, page_size tra 1 e MAX_PAGE_SIZE
    if($page_size < 1 || $page_size > MAX_PAGE_SIZE || $page_num < 1){
        $log->warning("Inputs OOB",["page_num" => $page_num, "page_size" => $page_size]);
        return [null, null];
    }

    return [$page_num, $page_size];
}

function get_total_pages($total_rows, $page_size){
    return max(1, (int)ceil($total_rows / $page_size)); // ceil() returns float
}

?>