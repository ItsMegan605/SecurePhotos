<?php
require_once __DIR__ . "/DatabaseManager.php";

class AccessDatabaseManager extends DatabaseManager{

    const MAX_USERNAME_ACCESSES = 100;
    const MAX_IP_ACCESSES = 100;
  
    private function countUsernameAccesses($username){
        
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE username = ? AND timestamp >= NOW() - INTERVAL 30 MINUTE;");
        mysqli_stmt_bind_param($query,"s", $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return ($result === null ? 0 : (int)$result["accesses"]);
    }

    private function countIPAccesses($ip_address){
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE ip_address = ? AND timestamp >= NOW() - INTERVAL 30 MINUTE;");
        mysqli_stmt_bind_param($query,"s", $ip_address);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return ($result === null ? 0 : (int)$result["accesses"]);
    }

    public function controlAccess($username, $ip_address){

        $allow = true;
        
        if(isIPBlocked($ip_address)){
            $allow = false;
        }
            
        if(countUsernameAccesses($username) >= MAX_USERNAME_ACCESSES){
            // inserisce timestamp nella tabella users
            $allow = false;
        }

        if(countIPAccesses($ip_address) >= MAX_IP_ACCESSES){
            // block ip -> inserisci timestamp nella tabella blocked_ips
            $allow = false;
        }

        return $allow;
    }
}
?>