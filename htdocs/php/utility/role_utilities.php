<?php

    function is_authenticated(){
        return isset($_SESSION["email"]);
    }

    function has_role($role){
        return (isset($_SESSION["role"]) && $_SESSION["role"] === $role);
    }

?>