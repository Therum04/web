<?php
function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $host = 'localhost';
    $port = '3307';
    $db   = 'hassan_web';
    $user = 'root';
    $pass = 'root';

    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
