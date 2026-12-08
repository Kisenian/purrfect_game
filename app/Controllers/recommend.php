<?php
require_once __DIR__ . '/../Core/dp.php';
require_once __DIR__ . '/../Core/session_handler.php';
require_once __DIR__ . '/../Core/auth.php';
require_once __DIR__ . '/../Models/Recommendation.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Необходимо войти в аккаунт'], JSON_UNESCAPED_UNICODE);
    exit();
}

$user = getCurrentUser();
$games = getRecommendations($user['id'], $conn, null, 4);

if (empty($games)) {
    echo json_encode(['error' => 'Вы оценили все игры! 🎉'], JSON_UNESCAPED_UNICODE);
    exit();
}

$mainGame = $games[0];
$additionalGames = array_slice($games, 1, 3);

echo json_encode([
    'main' => [
        'id' => $mainGame['id'],
        'title' => $mainGame['title'],
        'genre' => $mainGame['genre'],
        'description' => $mainGame['description'],
        'release_year' => $mainGame['release_year'],
        'image' => $mainGame['image'] ? '/images/games/' . $mainGame['image'] : '/Picture1.jpg'
    ],
    'additional' => array_map(fn($g) => [
        'id' => $g['id'],
        'title' => $g['title'],
        'genre' => $g['genre'],
        'release_year' => $g['release_year'],
        'image' => $g['image'] ? '/images/games/' . $g['image'] : '/Picture1.jpg'
    ], $additionalGames)
], JSON_UNESCAPED_UNICODE);