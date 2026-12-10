<?php

define('DBHOST', 'localhost');
define('DBNAME', 'secure_photos_db');
define('DBUSER', 'MES');
define('DBPASS', 'MES');

abstract class DatabaseManager {

    protected $connection;

    public function __construct(){

        $this->connection = mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);
        
        if($this->connection === false){    
            http_response_code(500);  //???
            // invia risposta status 500
            exit();
        }
        
        mysqli_set_charset($this->connection, "utf8mb4");
    }
   

    public function __destruct(){

        if(!is_null($this->connection)){
            mysqli_close($this->connection);
            $this->connection = null;
        }
    }
}
?>