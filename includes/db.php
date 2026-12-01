<?php
$databaseUrl = getenv('DATABASE_URL');

if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    $host = $parts['host'] ?? 'localhost';
    $port = (string) ($parts['port'] ?? '5432');
    $dbname = ltrim($parts['path'] ?? '/kost_ralajaz', '/');
    $user = $parts['user'] ?? 'postgres';
    $password = $parts['pass'] ?? '';

    parse_str($parts['query'] ?? '', $queryParams);
    $sslmode = $queryParams['sslmode'] ?? null;
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname" . ($sslmode ? ";sslmode=$sslmode" : '');
} else {
    $host = getenv('PGHOST') ?: 'localhost';
    $port = getenv('PGPORT') ?: '5432';
    $dbname = getenv('PGDATABASE') ?: 'kost_ralajaz';
    $user = getenv('PGUSER') ?: 'postgres';
    $password = getenv('PGPASSWORD') ?: 'postgres';

    $localConfig = __DIR__ . '/db.local.php';
    if (file_exists($localConfig)) {
        $local = require $localConfig;
        if (is_array($local)) {
            $host = $local['host'] ?? $host;
            $port = $local['port'] ?? $port;
            $dbname = $local['dbname'] ?? $dbname;
            $user = $local['user'] ?? $user;
            $password = $local['password'] ?? $password;
        }
    }

    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
}

try {
    $conn = new PDO($dsn, $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
