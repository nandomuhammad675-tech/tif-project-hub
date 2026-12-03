<?php
$config = require 'config/database.php';
$dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['dbname'] . ';charset=' . $config['charset'];
try {
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    $sql = file_get_contents('database/migrations_notifications.sql');
    $pdo->exec($sql);
    echo "Migration notifications applied successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
