
<?php

try {
    $databaseUrl = getenv('DATABASE_URL');

    if ($databaseUrl) {
        $url = parse_url($databaseUrl);

        $host = $url['host'];
        $port = $url['port'] ?? 5432;
        $dbname = ltrim($url['path'], '/');
        $user = rawurldecode($url['user']);
        $password = rawurldecode($url['pass']);

    } else {
        $config = require __DIR__ . '/db.local.php';

        $host = "localhost";
        $port = "5432";
        $dbname = "kost_ralajaz";
        $user = "postgres";
        $password = $config['password'];
    }

    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Koneksi database gagal.");
}
?>
