<?php

define('DBHOST', 'localhost');
define('DBNAME', 'secure_photos_db');
define('DBUSER', 'MES');
define('DBPASS', 'MES');

class DatabaseManager {

    private $connection;

    public function __construct(){

        $this->connection = mysqli_connect(DBHOST, DBUSER, DBPASS, DBNAME);
        
        if($this->connection === false){    
            http_response_code(500);  //???
            // invia risposta status 500
            exit();
        }
        
        mysqli_set_charset($this->connection, "utf8mb4");
    }

    public function getUser($email){ // aggiungere log

        $query = mysqli_prepare($this->connection,"SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($query,"s", $email);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return $result;
    }

    public function insertUser($username, $password, $email){  // aggiungere log
        
        $query = mysqli_prepare($this->connection,"INSERT INTO users (username, password, email) VALUES (?,?,?)");

        mysqli_stmt_bind_param($query,"sss", $username, $password, $email);

        $response_ok = mysqli_stmt_execute($query);

        mysqli_stmt_close($query);

        return $response_ok;
        
    }

    public function modifyPassword($email, $password){

        $query = mysqli_prepare($this->connection,"UPDATE users SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($query,"ss", $password, $email);

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return false;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;
    }

    public function searchUsers($substring, $page_number, $page_size){

        $query = mysqli_prepare($this->connection, "SELECT username, role FROM users WHERE username LIKE ? ORDER BY username LIMIT ? OFFSET ?");
        
        str_replace("_", "\\_", $substring);
        $pattern = "%" . $substring . "%";
        $offset = ($page_number - 1) * $page_size;
        mysqli_stmt_bind_param($query, "sii", $pattern, $page_size, $offset);

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_all($rows, MYSQLI_ASSOC);

        mysqli_stmt_close($query);
        return $result;
    }

    public function changeRole($role, $username){
        $query = mysqli_prepare($this->connection, "UPDATE users SET role = ? WHERE username = ? AND role <> 'ADMIN'");
        mysqli_stmt_bind_param($query,"ss", $role, $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return false;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;
    }


    public function countUsers($substring){
    
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS total FROM users WHERE username LIKE ?");
        $pattern = "%" . $substring . "%";
        mysqli_stmt_bind_param($query, "s", $pattern);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return $result;
    }

    public function insertPhoto($photo_id, $username, $description, $premium){
        
        $query = mysqli_prepare($this->connection,"INSERT INTO images (id, username, description, premium) VALUES (?,?,?,?)");
        
        mysqli_stmt_bind_param ($query,"sssi", $photo_id, $username, $description, $premium);

        $response_ok = mysqli_stmt_execute($query);

        mysqli_stmt_close($query);

        return $response_ok;

    }

    public function getCredentialsCollisions($email, $username){

        $query = mysqli_prepare($this->connection,"SELECT * FROM users WHERE email = ? OR username = ?");
        mysqli_stmt_bind_param($query,"ss", $email, $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_all($rows, MYSQLI_ASSOC);
        
        mysqli_stmt_close($query);

        return $result;
    }

    public function getPhotoInfo(String $photo_id){ // aggiungere log
        
        $query = mysqli_prepare($this->connection,"SELECT * FROM images WHERE id = ?");
        mysqli_stmt_bind_param($query,"s", $photo_id);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return $result;
    }

    public function getPhotos($page_number, $page_size, $premium){
    
        $query_header = "SELECT id AS image_id, username AS author, description AS caption, timestamp AS image_date, premium";

        if($premium)
            $sql_query = $query_header . " FROM images ORDER BY timestamp DESC LIMIT ? OFFSET ?";
        else
            $sql_query = $query_header . " FROM images WHERE premium = 0 ORDER BY timestamp DESC LIMIT ? OFFSET ?";

        $query = mysqli_prepare($this->connection, $sql_query);
        
        $offset = ($page_number - 1) * $page_size;
        mysqli_stmt_bind_param ($query, "ii", $page_size, $offset);

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_all($rows, MYSQLI_ASSOC);

        mysqli_stmt_close($query);
        return $result;
    }

    
    public function countPhotos($premium){

        if($premium)
            $sql_query = "SELECT COUNT(*) AS total FROM images";
        else
            $sql_query = "SELECT COUNT(*) AS total FROM images WHERE premium = 0";

        $query = mysqli_prepare($this->connection, $sql_query); // no user inputs, standard query

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return $result;
    }

    public function __destruct(){

        if(!is_null($this->connection)){
            mysqli_close($this->connection);
            $this->connection = null;
        }
    }

}
?>