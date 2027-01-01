<?php

require_once __DIR__ . "/DatabaseManager.php";

class ImagesDatabaseManager extends DatabaseManager{

    const MAX_OCCUPIED_MEMORY = 100*1024*1024;
    

    public function insertPhoto($photo_id, $username, $description, $premium, $dimension){
        
        $max_memory = self::MAX_OCCUPIED_MEMORY;
        mysqli_begin_transaction($this->connection);

        $query = mysqli_prepare($this->connection, "UPDATE users SET occupied_memory = occupied_memory + ? WHERE username = ? AND occupied_memory + ? <= ?");
        if(!$query){
            $this->log->dbError("Memory reservation prepare failed", ["username" => $username, "error" => mysqli_error($this->connection)]);
            mysqli_rollback($this->connection);
            return "FAIL";
        }
        mysqli_stmt_bind_param($query, "isii", $dimension, $username, $dimension, $max_memory);

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("Memory reservation failed", ["username" => $username]);
            mysqli_stmt_close($query);
            mysqli_rollback($this->connection);
            return "FAIL";
        }
        if(mysqli_stmt_affected_rows($query) !== 1){
            $this->log->warning("Memory full or user not found", ["username" => $username, "dimension" => $dimension]);
            mysqli_stmt_close($query);
            mysqli_rollback($this->connection);
            return "FULL";
        }

        mysqli_stmt_close($query);

        $query = mysqli_prepare($this->connection,"INSERT INTO images (id, username, description, premium, dimension) VALUES (?,?,?,?, ?)");
        if(!$query){
            $this->log->dbError("insertPhoto prepare failed", ["photo_id" => $photo_id, "username" => $username, "error" => mysqli_error($this->connection)]);
            mysqli_rollback($this->connection);
            return "FAIL";
        }

        mysqli_stmt_bind_param ($query,"sssii", $photo_id, $username, $description, $premium, $dimension);

        $response = mysqli_stmt_execute($query);

        mysqli_stmt_close($query);

        if(!$response){
            $this->log->dbError("insertPhoto query failed", ["photo_id" => $photo_id, "username" => $username]);
            mysqli_rollback($this->connection);
            return "FAIL"; 
        }

        mysqli_commit($this->connection);
        return "OK";
    }


    public function getPhotoInfo(String $photo_id){ 
        
        $query = mysqli_prepare($this->connection, "SELECT * FROM images WHERE id = ?");
        if(!$query){
            $this->log->dbError("getPhotoInfo prepare failed", ["photo_id" => $photo_id, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"s", $photo_id);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("getPhotoInfo query failed", ["photo_id" => $photo_id]);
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
        if(!$query){
            $this->log->dbError("getPhotos prepare failed", ["error" => mysqli_error($this->connection)]);
            return null;
        }

        $offset = ($page_number - 1) * $page_size;
        mysqli_stmt_bind_param ($query, "ii", $page_size, $offset);

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("getPhotos query failed");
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

        $query = mysqli_prepare($this->connection, $sql_query);
        if(!$query){
            $this->log->dbError("countPhotos prepare failed", ["error" => mysqli_error($this->connection)]);
            return null;
        }

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("countPhotos query failed");
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return $result;
    }
}

?>