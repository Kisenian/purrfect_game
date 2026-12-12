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
$game_id = (int) ($_POST['game_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($game_id <= 0 || !in_array($action, ['add', 'remove'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Неверные данные'], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    if ($action === 'add') {
        // Избранная игра — это игра с оценкой ровно 10
        $score = 10;
        // Проверяем, есть ли уже запись
        $stmt = $conn->prepare("SELECT id FROM ratings WHERE user_id = ? AND game_id = ?");
        $stmt->bind_param("ii", $user['id'], $game_id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            // Запись есть — обновляем оценку до 10 и помечаем как любимое
            $stmt = $conn->prepare("UPDATE ratings SET score = ?, is_favorite = 1 WHERE user_id = ? AND game_id = ?");
            $stmt->bind_param("iii", $score, $user['id'], $game_id);
        } else {
            // Записи нет — создаём с максимальной оценкой (10)
            $stmt = $conn->prepare("INSERT INTO ratings (user_id, game_id, score, is_favorite) VALUES (?, ?, ?, 1)");
            $stmt->bind_param("iii", $user['id'], $game_id, $score);
        }
        $stmt->execute();
        echo json_encode(['success' => true, 'favorited' => true], JSON_UNESCAPED_UNICODE);

    } else { // remove
        // Удаляем запись полностью
        $stmt = $conn->prepare("DELETE FROM ratings WHERE user_id = ? AND game_id = ?");
        $stmt->bind_param("ii", $user['id'], $game_id);
        $stmt->execute();
        echo json_encode(['success' => true, 'favorited' => false], JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Ошибка базы данных'], JSON_UNESCAPED_UNICODE);
}