<?php

    function is_POST_string($key){
        return (isset($_POST[$key]) && is_string($_POST[$key]));
    }

    function is_GET_string($key){
        return (isset($_GET[$key]) && is_string($_GET[$key]));
    }

    function is_authenticated(){
        return isset($_SESSION["email"]);
    }

    function has_role($role){
        return (isset($_SESSION["role"]) && $_SESSION["role"] === $role);
    }

?>