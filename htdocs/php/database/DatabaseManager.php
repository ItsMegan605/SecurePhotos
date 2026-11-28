<?php

require_once __DIR__ . '/DB_parameters.php';

class DatabaseManager {

    private $connection;

    public function __construct(){

        $this->connection = mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);
        
        if($this->connection === false){    
            http_response_code(500);  
            // invia risposta status 500
            exit();
        }
    }

    public function getUser(String $username){ // aggiungere log

        
        $query = mysqli_prepare($this->connection,"SELECT * FROM users WHERE username = ?");
        mysqli_stmt_bind_param($query,"s", $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            http_response_code(500); 
            // invia risposta
            exit();
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_all($rows, MYSQLI_ASSOC);

        mysqli_stmt_close($query);

        return $result;
    }

    public function insertUser($username, $password, $email){  // aggiungere log
        
        $query = mysqli_prepare($this->connection,"INSERT INTO users (username, password, email, role) VALUES (?,?,?, 'USER')");
        
        $hashed_password =  password_hash($password, PASSWORD_ARGON2ID);

        mysqli_stmt_bind_param($query,"sss", $username, $hashed_password, $email);

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            http_response_code(500); 
            // invia risposta
            exit();
        }

        mysqli_stmt_close($query);
    }

    public function __destruct(){

        if(!is_null($this->connection)){
            mysqli_close($this->connection);
            $this->connection = null;
        }
    }
}

?>