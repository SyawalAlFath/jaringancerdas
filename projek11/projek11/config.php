<?php
declare(strict_types=1);

function get_database(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('PROJEK11_DB_HOST') ?: getenv('DB_HOST') ?: getenv('TIDB_HOST') ?: 'localhost';
    $port = getenv('PROJEK11_DB_PORT') ?: getenv('DB_PORT') ?: getenv('TIDB_PORT') ?: '3306';
    $name = getenv('PROJEK11_DB_NAME') ?: getenv('DB_NAME') ?: getenv('TIDB_DATABASE') ?: 'multimedia_db';
    $user = getenv('PROJEK11_DB_USER') ?: getenv('DB_USER') ?: getenv('TIDB_USER') ?: 'root';
    $pass = getenv('PROJEK11_DB_PASS') ?: getenv('DB_PASS') ?: getenv('TIDB_PASSWORD') ?: '';
    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $sslSetting = strtolower((string) (getenv('DB_SSL') ?: ''));
    $useTls = $sslSetting === 'true' || $sslSetting === '1' || getenv('TIDB_HOST') !== false;
    if ($useTls && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $caPath = getenv('DB_SSL_CA') ?: '/etc/ssl/cert.pem';
        if (is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }
    $pdo = new PDO($dsn, $user, $pass, $options);

    return $pdo;
}
