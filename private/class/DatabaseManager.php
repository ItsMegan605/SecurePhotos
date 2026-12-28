<?php

require_once __DIR__ . "/LogManager.php";

define('DBHOST', 'localhost');
define('DBNAME', 'secure_photos_db');
define('DBUSER', 'MES');
define('DBPASS', 'MES');

abstract class DatabaseManager {

    protected $connection;
    protected LogManager $log;

    public function __construct(){

        mysqli_report(MYSQLI_REPORT_OFF);

        $this->connection = mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);
        $this->log = new LogManager("database_query");
        
        if(!$this->connection){    
            http_response_code(500); 
            $this->log->dbError("Connection to the DB failed", ["error" => mysqli_connect_error()]);
            include $_SERVER["DOCUMENT_ROOT"] . "/php/info/error.php";
            exit;
        }
        
        mysqli_set_charset($this->connection, "utf8mb4");
        mysqli_query($this->connection, "SET time_zone = '" . date("P") . "'");
    }

    public function __destruct(){

        if($this->connection){
            mysqli_close($this->connection);
            $this->connection = null;
        }
    }
}
?>