<?php
declare(strict_types=1);

$host = getenv('PROJEK1_DB_HOST') ?: getenv('DB_HOST') ?: getenv('TIDB_HOST') ?: 'localhost';
$port = getenv('PROJEK1_DB_PORT') ?: getenv('DB_PORT') ?: getenv('TIDB_PORT') ?: '3306';
$dbname = getenv('PROJEK1_DB_NAME') ?: getenv('DB_NAME') ?: getenv('TIDB_DATABASE') ?: 'multimedia_2';
$username = getenv('PROJEK1_DB_USER') ?: getenv('DB_USER') ?: getenv('TIDB_USER') ?: 'root';
$password = getenv('PROJEK1_DB_PASS') ?: getenv('DB_PASS') ?: getenv('TIDB_PASSWORD') ?: '';
$hasRemoteHost = getenv('PROJEK1_DB_HOST') !== false || getenv('DB_HOST') !== false || getenv('TIDB_HOST') !== false;
$sslSetting = strtolower((string) (getenv('DB_SSL') ?: ''));
$useTls = $sslSetting === 'true' || $sslSetting === '1' || getenv('TIDB_HOST') !== false;

try {
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if ($useTls && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $caPath = getenv('DB_SSL_CA') ?: '/etc/ssl/cert.pem';
        if (is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }

    if ($hasRemoteHost) {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
    } else {
        $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password, $options);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
        $pdo->exec("USE `$dbname`");
        $pdo->exec("CREATE TABLE IF NOT EXISTS assets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            file_name VARCHAR(500) NOT NULL,
            file_type VARCHAR(20) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL,
            upload_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
} catch (PDOException $exception) {
    error_log('Project 1 database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    die('Database belum tersambung. Pastikan database online dan Environment Variables Vercel sudah diisi.');
}
?>
