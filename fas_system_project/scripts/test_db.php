<?php
require __DIR__ . '/../config/bootstrap.php';
try {
    $db = \App\Core\Database::getInstance();
    $conn = $db->getConnection();
    $res = $conn->query('SELECT 1')->fetchColumn();
    echo 'DB_OK:' . $res . PHP_EOL;
} catch (Exception $e) {
    echo 'DB_ERR:' . $e->getMessage() . PHP_EOL;
}
