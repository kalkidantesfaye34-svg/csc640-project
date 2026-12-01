<?php

function requiredEnvironmentVariable(string $name): string
{
    $value = getenv($name);

    if ($value === false || $value === '') {
        throw new RuntimeException("Required environment variable $name is not set");
    }

    return $value;
}

try {
    $host = requiredEnvironmentVariable('DB_HOST');
    $dbname = requiredEnvironmentVariable('DB_NAME');
    $username = requiredEnvironmentVariable('DB_USER');
    $password = requiredEnvironmentVariable('DB_PASSWORD');

    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException | RuntimeException $e) {
    error_log("DATABASE CONNECTION ERROR: " . $e->getMessage());
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(["error" => "Database unavailable"]);
    exit;
}