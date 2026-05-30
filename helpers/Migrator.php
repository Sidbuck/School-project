<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Config.php';


class Migrator {

    public static function ensure(): void {
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_schema_checked'])) {
            return;
        }
        try {
            $conn = Database::getInstance()->getConnection();
            self::createUsersTable($conn);
            self::ensureDefaultAdmin($conn);
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['_schema_checked'] = true;
            }
        } catch (Throwable $e) {
            
        }
    }

    private static function createUsersTable(PDO $conn): void {
        $conn->exec(
            "CREATE TABLE IF NOT EXISTS users (
                id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email          VARCHAR(190) NOT NULL UNIQUE,
                name           VARCHAR(255) NOT NULL,
                password_hash  VARCHAR(255) NOT NULL,
                role           ENUM('admin','editor','user') NOT NULL DEFAULT 'user',
                email_verified TINYINT(1) NOT NULL DEFAULT 0,
                verify_token   VARCHAR(128) NULL,
                created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_token (verify_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci"
        );
    }

    private static function ensureDefaultAdmin(PDO $conn): void {
        $row = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch();
        if ((int)$row['c'] > 0) return;

        $email = strtolower(trim(Config::$defaultAdminEmail));
        $pwd   = password_hash(Config::$defaultAdminPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (email, name, password_hash, role, email_verified, verify_token, created_at)
             VALUES (?, ?, ?, 'admin', 1, NULL, NOW())
             ON DUPLICATE KEY UPDATE role='admin', email_verified=1"
        );
        $stmt->execute([$email, Config::$defaultAdminName, $pwd]);
    }
}
