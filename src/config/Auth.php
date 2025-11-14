<?php
class Auth {
    private $conn;
    private $table_name = "api_keys";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function validateApiKey($api_key) {
        if (empty($api_key)) {
            return false;
        }

        $query = "SELECT id, user_id, is_active 
                  FROM " . $this->table_name . " 
                  WHERE api_key = :api_key AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $api_key);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    public function getApiKeyFromHeader() {
        $headers = getallheaders();
        
        // Проверяем различные возможные заголовки для API ключа
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        } elseif (isset($headers['x-api-key'])) {
            return $headers['x-api-key'];
        } elseif (isset($headers['Authorization'])) {
            $auth_header = $headers['Authorization'];
            if (strpos($auth_header, 'Bearer ') === 0) {
                return substr($auth_header, 7);
            }
        }
        
        return null;
    }
}
?>