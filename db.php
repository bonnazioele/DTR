<?php
// db.php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$port = '5432';
$dbname = 'dtr_system';
$user = 'postgres';
$password = 'Philippines123!'; // change this

$conn = pg_connect(
    "host={$host} port={$port} dbname={$dbname} user={$user} password={$password}"
);

if (!$conn) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed.'
    ]);
    exit;
}
?>