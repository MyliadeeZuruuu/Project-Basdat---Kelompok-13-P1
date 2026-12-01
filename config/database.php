<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "pgsql:host=127.0.0.1;port=5432;dbname=fezia_db";
        $pdo = new PDO($dsn, 'postgres', 'xxx', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,
        ]);
    }
    return $pdo;
}
