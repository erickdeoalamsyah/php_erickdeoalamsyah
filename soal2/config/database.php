<?php
declare(strict_types=1);


 // Koneksi database menggunakan PDO.


$host = '127.0.0.1';
$db   = 'soal2_db';
$user = 'root';   // user laragon 
$pass = '';       // password
$charset = 'latin1';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // error → exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // fetch assoc
    PDO::ATTR_EMULATE_PREPARES   => false,                  // native prepared
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo "Database connection failed.";
    exit;
}
