
<?php

$config = require __DIR__ . '/db.local.php';

$host = "localhost";
$port = "5432";
$dbname = "kost_ralajaz";
$user = "postgres";
$password = $config['password'];

try {
    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

