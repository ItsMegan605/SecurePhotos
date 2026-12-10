<?php
require_once __DIR__ . "/DatabaseManager.php";

class AccessDatabaseManager extends DatabaseManager{

    const MAX_USERNAME_ACCESSES = 100;
    const MAX_IP_ACCESSES = 100;
    const BLOCK_DURATION = 30 * 60;     // deve essere espresso in secondi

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
        
        if($this->isIPBlocked($ip_address)){
            $allow = false;
        }
            
        if($this->countUsernameAccesses($username) >= self::MAX_USERNAME_ACCESSES){
            $this->blockUserAccount($username);
            $allow = false;
        }

        if($this->countIPAccesses($ip_address) >= self::MAX_IP_ACCESSES){
            $this->blacklistIP($ip_address);
            $allow = false;
        }

        return $allow;
    }

    private function isIPBlocked($ip_address){
        $query = mysqli_prepare($this->connection, "SELECT * FROM blocked_ips WHERE ip_address = ? AND blocked_until > UNIX_TIMESTAMP()");
        mysqli_stmt_bind_param($query,"s", $ip_address);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return ($result !== null);
    }

    private function blockUserAccount($username){
        $query = mysqli_prepare($this->connection, "UPDATE users SET blocked_until = NOW() + INTERVAL 30 MINUTE WHERE username = ?");

        mysqli_stmt_bind_param($query, "s", $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return false;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;         // il problema è che se qui fallisce la query che facciamo
    }

    private function blacklistIP($ip_address){
        $query = mysqli_prepare($this->connection, "INSERT INTO blocked_ips (ip_address, blocked_until)
                                                    VALUES (?, NOW() + INTERVAL 30 MINUTE)
                                                    ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until)");
  
        mysqli_stmt_bind_param($query,"s", $ip_address);

        $response_ok = mysqli_stmt_execute($query);

        mysqli_stmt_close($query);

        return $response_ok;    // controllare l'esito della query
    }


    public function isUserBlocked($username){
        $query = mysqli_prepare($this->connection, "SELECT * FROM users WHERE username = ? AND blocked_until > UNIX_TIMESTAMP()");
        mysqli_stmt_bind_param($query,"s", $username);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return ($result !== null);
    }
}
?>