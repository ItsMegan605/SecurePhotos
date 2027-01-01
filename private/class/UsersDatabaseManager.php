<?php

require_once __DIR__ . "/DatabaseManager.php";

class UsersDatabaseManager extends DatabaseManager{

    public function getUser($email){ 

        $query = mysqli_prepare($this->connection,"SELECT * FROM users WHERE email = ?");
        if(!$query){
            $this->log->dbError("getUser prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"s", $email);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("getUser query failed", ["email" => $email]);     
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return is_null($result) ? false : $result;
    }

    public function insertUser($username, $password, $email){  
        
        $query = mysqli_prepare($this->connection,"INSERT INTO users (username, password, email) VALUES (?,?,?)");
        if(!$query){
            $this->log->dbError("insertUser prepare failed", ["email" => $email, "username"=>$username, "error" => mysqli_error($this->connection)]);
            return false;
        }

        mysqli_stmt_bind_param($query,"sss", $username, $password, $email);

        $response_ok = mysqli_stmt_execute($query);
        if(!$response_ok)
            $this->log->dbError("insertUser query failed", ["email" => $email, "username"=>$username]);
        mysqli_stmt_close($query);

        return $response_ok;
        
    }

    public function modifyPassword($email, $password){
        // changing the password ALWAYS unlocks the account
        $query = mysqli_prepare($this->connection,"UPDATE users SET password = ?, blocked_until = NOW(), password_changed_at = NOW() WHERE email = ?");
        if(!$query){
            $this->log->dbError("modifyPassword prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"ss", $password, $email);

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("modifyPassword query failed", ["email" => $email]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;
    }

    public function searchUsers($substring, $page_number, $page_size){

        $query = mysqli_prepare($this->connection, "SELECT username, role FROM users WHERE username LIKE ? ORDER BY username LIMIT ? OFFSET ?");
        if(!$query){
            $this->log->dbError("searchUsers prepare failed", ["substring" => $substring, "error" => mysqli_error($this->connection)]);
            return null;
        }
        
        $substring = str_replace("_", "\\_", $substring);
        $pattern = "%" . $substring . "%";
        $offset = ($page_number - 1) * $page_size;
        mysqli_stmt_bind_param($query, "sii", $pattern, $page_size, $offset);

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("searchUsers query failed", ["substring" => $substring]);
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
        if(!$query){
            $this->log->dbError("changeRole prepare failed", ["username" => $username, "new_role" => $role, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"ss", $role, $username);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("changeRole query failed", ["username" => $username, "new_role" => $role]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows; 
    }

    public function countUsers($substring){
    
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS total FROM users WHERE username LIKE ?");
        if(!$query){
            $this->log->dbError("countUsers prepare failed", ["substring" => $substring, "error" => mysqli_error($this->connection)]);
            return null;
        }
        $substring = str_replace("_", "\\_", $substring);
        $pattern = "%" . $substring . "%";
        mysqli_stmt_bind_param($query, "s", $pattern);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("countUsers query failed", ["substring" => $substring]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return $result;
    }

    
    public function getCredentialsCollisions($email, $username){

        $query = mysqli_prepare($this->connection,"SELECT * FROM users WHERE email = ? OR username = ?");
        if(!$query){
            $this->log->dbError("getCredentialsCollisions prepare failed", ["email" => $email, "username"=>$username, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"ss", $email, $username);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("getCredentialsCollisions query failed", ["email" => $email, "username"=>$username]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_all($rows, MYSQLI_ASSOC);
        
        mysqli_stmt_close($query);

        return $result;
    }

    public function hasPasswordChanged($email, $last_modification){
        
        $query = mysqli_prepare($this->connection, "SELECT 1 FROM users WHERE email = ? AND password_changed_at > ?");
        if(!$query){
            $this->log->dbError("hasPasswordChanged prepare failed", ["email" => $email, "last_modification" => $last_modification, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"ss", $email, $last_modification);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("hasPasswordChanged query failed", ["email" => $email, "last_modification" => $last_modification]);
            mysqli_stmt_close($query);
            return null;
        }

        $result = mysqli_stmt_get_result($query);
        $row = mysqli_fetch_row($result);
        mysqli_stmt_close($query);

        return $row !== null;
    }
}

?>