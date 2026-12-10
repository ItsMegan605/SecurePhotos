<?php
require_once __DIR__ . "/DatabaseManager.php";

class AccessDatabaseManager extends DatabaseManager{

    const MAX_EMAIL_ACCESSES = 50;
    const MAX_IP_ACCESSES = 50;
    
    // access window duration
    const EMAIL_ACCESS_WINDOW = 2;
    const IP_ACCESS_WINDOW = 2;

    // how long the block persists
    const EMAIL_BLOCK_DURATION = 2;     
    const IP_BLOCK_DURATION = 2;

    private function countEmailAccesses($email){
        $email_window = self::EMAIL_ACCESS_WINDOW;
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE email = ? AND timestamp >= NOW() - INTERVAL ? MINUTE;");
        mysqli_stmt_bind_param($query,"si", $email, $email_window);
        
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
        
        $ip_window = self::IP_ACCESS_WINDOW;
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE ip_address = ? AND timestamp >= NOW() - INTERVAL ? MINUTE;");
        mysqli_stmt_bind_param($query,"si", $ip_address, $ip_window);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return ($result === null ? 0 : (int)$result["accesses"]);
    }

    public function controlAccess($email, $ip_address){

        $allow = true;
        
        $this->registerAccess($email, $ip_address);
        
        if($this->isIPBlocked($ip_address)){
            $allow = false;
        }
            
        if($this->countEmailAccesses($email) >= self::MAX_EMAIL_ACCESSES){
            $this->blockUserAccount($email);
            $allow = false;
        }

        if($this->countIPAccesses($ip_address) >= self::MAX_IP_ACCESSES){
            $this->blacklistIP($ip_address);
            $allow = false;
        }


        return $allow;
    }
    
    private function registerAccess($email, $ip_address){
        
        $query = mysqli_prepare($this->connection,"INSERT INTO access (ip_address, email, timestamp) VALUES (?,?, NOW())");

        mysqli_stmt_bind_param ($query,"ss", $ip_address, $email);

        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return null;
        }
        
        mysqli_stmt_close($query);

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

    private function blockUserAccount($email){
        $block_duration = self::EMAIL_BLOCK_DURATION;
        $query = mysqli_prepare($this->connection, "UPDATE users SET blocked_until = NOW() + INTERVAL ? MINUTE WHERE email = ?");

        mysqli_stmt_bind_param($query, "is", $block_duration, $email);
        
        if(!mysqli_stmt_execute($query)){
            mysqli_stmt_close($query);
            return false;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;         // il problema è che se qui fallisce la query che facciamo
    }

    private function blacklistIP($ip_address){
        $ip_block_duration = self::IP_BLOCK_DURATION;
        $query = mysqli_prepare($this->connection, "INSERT INTO blocked_ips (ip_address, blocked_until)
                                                    VALUES (?, NOW() + INTERVAL ? MINUTE)
                                                    ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until)");
  
        mysqli_stmt_bind_param($query,"si", $ip_address, $ip_block_duration);

        $response_ok = mysqli_stmt_execute($query);

        mysqli_stmt_close($query);

        return $response_ok;    // controllare l'esito della query
    }


    public function isUserBlocked($email){
        $query = mysqli_prepare($this->connection, "SELECT * FROM users WHERE email = ? AND blocked_until > UNIX_TIMESTAMP()");
        mysqli_stmt_bind_param($query,"s", $email);
        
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