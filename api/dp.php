<?php

$host = 'db';
$username = 'user';
$password = 'password';
$database = 'appDB';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'error' => 'Ошибка подключения к бд' . $conn->connect_error
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn->set_charset('utf8mb4');

$result = $conn->query("SELECT COUNT(*) as total FROM games");
$count = $result->fetch_assoc()['total'];
$gamesResult = $conn->query("SELECT * FROM games");
$gamesResult = $conn->query("SELECT * FROM games");
$games = [];
while ($row = $gamesResult->fetch_assoc()) {
    $games[] = $row;
}