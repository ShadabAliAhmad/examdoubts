<?php
// config/database.php

date_default_timezone_set('Asia/Kolkata');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "exdoubts_edu";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $conn->exec("SET time_zone = '+05:30'");

} catch (PDOException $e) {
    error_log($e->getMessage(), 3, __DIR__ . "/../logs/error.log");
    die("Database Connection Failed");
}
