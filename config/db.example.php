<?php
// Copy this file to db.php and configure your local database credentials.

$host = getenv('AMEXO_DB_HOST') ?: 'localhost';
$dbname = getenv('AMEXO_DB_NAME') ?: 'amexo_db';
$username = getenv('AMEXO_DB_USER') ?: 'YOUR_DATABASE_USERNAME';
$password = getenv('AMEXO_DB_PASSWORD') ?: 'YOUR_DATABASE_PASSWORD';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('AMEXO DB connection error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Database connection is temporarily unavailable.'
    ]);
    exit;
}
