<?php

    function is_authenticated(){
        return isset($_SESSION["username"]);
    }

    function has_role($role){
        return (isset($_SESSION["role"]) && $_SESSION["role"] === $role);
    }

?>