<?php
require_once __DIR__ . "/DatabaseManager.php";

class AccessDatabaseManager extends DatabaseManager{
    
    // access window duration mins
    const EMAIL_ACCESS_WINDOW = 10;
    const IP_ACCESS_WINDOW = 10;

    // how long the block persists
    const EMAIL_BLOCK_DURATION = 30;     
    const IP_BLOCK_DURATION = 30;

    public function countEmailAccesses($email, $access_type){
        
        $email_window = self::EMAIL_ACCESS_WINDOW;
        
        switch ($access_type) {
            case 'RECOVERY_MAIL': // recovery: ip + email
                $ip_address = $_SERVER["REMOTE_ADDR"];
                $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE email = ? AND ip_address = ? AND access_type = 'RECOVERY_MAIL' AND timestamp >= NOW() - INTERVAL ? MINUTE;");
                if(!$query){
                    $this->log->dbError("countEmailAccesses prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
                    return null;
                }
                mysqli_stmt_bind_param($query,"ssi", $email, $ip_address, $email_window);
                break;

            case 'LOGIN_FAIL':
            case 'OTP_FAIL':
                // only failures inside the window AND after the last password change
                // changing the password unlocks the account, so older failures must not re-block it
                $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE email = ? AND (access_type = 'LOGIN_FAIL' OR access_type = 'OTP_FAIL') AND timestamp >= NOW() - INTERVAL ? MINUTE AND timestamp > (SELECT password_changed_at FROM users WHERE email = ?);");
                if(!$query){
                    $this->log->dbError("countEmailAccesses prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
                    return null;
                }
                mysqli_stmt_bind_param($query,"sis", $email, $email_window, $email);
                break;
                
            default: // others: email only
                $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE email = ? AND access_type = ? AND timestamp >= NOW() - INTERVAL ? MINUTE;");
                if(!$query){
                    $this->log->dbError("countEmailAccesses prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
                    return null;
                }
                mysqli_stmt_bind_param($query,"ssi", $email, $access_type, $email_window);
                break;
        }

        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("countEmailAccesses query failed", ["email" => $email]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return ($result === null ? 0 : (int)$result["accesses"]);
    }

    
    public function countIPAccesses($ip_address){
        
        $ip_window = self::IP_ACCESS_WINDOW;
        $query = mysqli_prepare($this->connection, "SELECT COUNT(*) AS accesses FROM access WHERE ip_address = ? AND access_type <> 'OTP_FAIL' AND access_type <> 'REGISTER_ALERT' AND timestamp >= NOW() - INTERVAL ? MINUTE;");
        if(!$query){
            $this->log->dbError("countIPAccesses prepare failed", ["error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"si", $ip_address, $ip_window);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("countIPAccesses query failed");
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);
        return ($result === null ? 0 : (int)$result["accesses"]);
    }


    
    public function registerAccess($email, $ip_address, $access_type){
        
        $query = mysqli_prepare($this->connection,"INSERT INTO access (ip_address, email, access_type, timestamp) VALUES (?,?,?, NOW())");
        if(!$query){
            $this->log->dbError("registerAccess prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
            return false;
        }

        mysqli_stmt_bind_param ($query,"sss", $ip_address, $email, $access_type);

        $outcome = mysqli_stmt_execute($query);
        if(!$outcome)
            $this->log->dbError("registerAccess query failed", ["email" => $email]);
        
        mysqli_stmt_close($query);
        return $outcome;
    }

    public function isIPBlocked($ip_address){
        
        $query = mysqli_prepare($this->connection, "SELECT * FROM blocked_ips WHERE ip_address = ? AND blocked_until > NOW()");
        if(!$query){
            $this->log->dbError("isIPBlocked prepare failed", ["error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"s", $ip_address);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("isIPBlocked query failed");
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_get_result($query);
        $result = mysqli_fetch_assoc($rows);

        mysqli_stmt_close($query);

        return ($result !== null);
    }

    public function blockUserAccount($email){
        $block_duration = self::EMAIL_BLOCK_DURATION;
        $query = mysqli_prepare($this->connection, "UPDATE users SET blocked_until = NOW() + INTERVAL ? MINUTE WHERE email = ?");
        if(!$query){
            $this->log->dbError("blockUserAccount prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
            return null;
        }

        mysqli_stmt_bind_param($query, "is", $block_duration, $email);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("blockUserAccount query failed", ["email" => $email]);
            mysqli_stmt_close($query);
            return null;
        }

        $rows = mysqli_stmt_affected_rows($query);

        mysqli_stmt_close($query);

        return (bool)$rows;      
    }

    public function blacklistIP($ip_address){
        $ip_block_duration = self::IP_BLOCK_DURATION;
        $query = mysqli_prepare($this->connection, "INSERT INTO blocked_ips (ip_address, blocked_until)
                                                    VALUES (?, NOW() + INTERVAL ? MINUTE)
                                                    ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until)");
        if(!$query){
            $this->log->dbError("blacklistIP prepare failed", ["error" => mysqli_error($this->connection)]);
            return false;
        }
        mysqli_stmt_bind_param($query,"si", $ip_address, $ip_block_duration);

        $response_ok = mysqli_stmt_execute($query);
        if(!$response_ok)
            $this->log->dbError("blacklistIP query failed");

        mysqli_stmt_close($query);

        return $response_ok;
    }


    public function isUserBlocked($email){
        $query = mysqli_prepare($this->connection, "SELECT * FROM users WHERE email = ? AND blocked_until > NOW()");
        if(!$query){
            $this->log->dbError("isUserBlocked prepare failed", ["email" => $email, "error" => mysqli_error($this->connection)]);
            return null;
        }
        mysqli_stmt_bind_param($query,"s", $email);
        
        if(!mysqli_stmt_execute($query)){
            $this->log->dbError("isUserBlocked query failed", ["email" => $email]);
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