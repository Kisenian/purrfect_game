<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../app/Core/dp.php';
require_once __DIR__ . '/../app/Core/session_handler.php';
require_once __DIR__ . '/../app/Core/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Необходимо войти в аккаунт'], JSON_UNESCAPED_UNICODE);
    exit();
}

$user = getCurrentUser();
$game_id = isset($_POST['game_id']) ? (int) $_POST['game_id'] : 0;
$action = $_POST['action'] ?? 'rate';

if ($game_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Неверный ID игры'], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    // 1. ПРОВЕРЯЕМ ДЕЙСТВИЕ ПЕРЕД ВСЕМ ОСТАЛЬНЫМ
    if ($action === 'reset') {
        $stmt = $conn->prepare("DELETE FROM ratings WHERE user_id = ? AND game_id = ?");
        $stmt->bind_param("ii", $user['id'], $game_id);
        $stmt->execute();

        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit(); // ВАЖНО: сразу выходим, не проверяя score ниже!
    }

    // 2. Если это не reset, значит мы ставим оценку
    $score = isset($_POST['score']) ? (int) $_POST['score'] : 0;

    if ($score < 1 || $score > 10) {
        http_response_code(400);
        echo json_encode(['error' => 'Оценка должна быть от 1 до 10'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Любимая (избранная) игра — это игра с оценкой, равной ровно 10
    $is_favorite = ($score == 10) ? 1 : 0;

    $stmt = $conn->prepare("SELECT id FROM ratings WHERE user_id = ? AND game_id = ?");
    $stmt->bind_param("ii", $user['id'], $game_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        // Обновляем существующую (вместе с признаком любимой игры)
        $stmt = $conn->prepare("UPDATE ratings SET score = ?, is_favorite = ? WHERE user_id = ? AND game_id = ?");
        $stmt->bind_param("iiii", $score, $is_favorite, $user['id'], $game_id);
    } else {
        // Создаём новую
        $stmt = $conn->prepare("INSERT INTO ratings (user_id, game_id, score, is_favorite) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiii", $user['id'], $game_id, $score, $is_favorite);
    }
    $stmt->execute();

    echo json_encode(['success' => true, 'score' => $score], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка базы данных'], JSON_UNESCAPED_UNICODE);
}