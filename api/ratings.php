<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/dp.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : null;

if ($method === 'GET') {
    if ($id !== null) {
        $stmt = $conn->prepare('SELECT * FROM ratings WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $rating = $result->fetch_assoc();

        if (!$rating) {
            http_response_code(404);
            echo json_encode(['error' => 'Оценка не найдена'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode($rating, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($user_id !== null) {
        $stmt = $conn->prepare('SELECT * FROM ratings WHERE user_id = ? ORDER BY id');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query('SELECT * FROM ratings ORDER BY id');
    }

    $ratings = [];
    while ($row = $result->fetch_assoc()) {
        $ratings[] = $row;
    }
    echo json_encode($ratings, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['user_id']) || !isset($data['game_id']) || !isset($data['score'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Не указаны user_id, game_id или score'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $score = (int) $data['score'];
    if ($score < 1 || $score > 10) {
        http_response_code(400);
        echo json_encode(['error' => 'Оценка должна быть от 1 до 10'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $is_favorite = isset($data['is_favorite']) ? (int) $data['is_favorite'] : 0;

    $stmt = $conn->prepare('INSERT INTO ratings (user_id, game_id, score, is_favorite) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iiii', $data['user_id'], $data['game_id'], $score, $is_favorite);

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка создания оценки'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(201);
    echo json_encode([
        'id' => $conn->insert_id,
        'user_id' => $data['user_id'],
        'game_id' => $data['game_id'],
        'score' => $score,
        'is_favorite' => (bool) $is_favorite
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($id === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Укажите ID оценки в URL (?id=...)'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $check_stmt = $conn->prepare('SELECT id FROM ratings WHERE id = ?');
    $check_stmt->bind_param('i', $id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Оценка не найдена'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $score = isset($data['score']) ? (int) $data['score'] : null;
    if ($score !== null && ($score < 1 || $score > 10)) {
        http_response_code(400);
        echo json_encode(['error' => 'Оценка должна быть от 1 до 10'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $is_favorite = isset($data['is_favorite']) ? (int) $data['is_favorite'] : null;

    if ($score !== null && $is_favorite !== null) {
        $stmt = $conn->prepare('UPDATE ratings SET score = ?, is_favorite = ? WHERE id = ?');
        $stmt->bind_param('iii', $score, $is_favorite, $id);
    } elseif ($score !== null) {
        $stmt = $conn->prepare('UPDATE ratings SET score = ? WHERE id = ?');
        $stmt->bind_param('ii', $score, $id);
    } elseif ($is_favorite !== null) {
        $stmt = $conn->prepare('UPDATE ratings SET is_favorite = ? WHERE id = ?');
        $stmt->bind_param('ii', $is_favorite, $id);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Не указаны данные для обновления'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt->execute();
    echo json_encode(['message' => 'Оценка обновлена', 'id' => $id], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'DELETE') {
    if ($id === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Укажите ID оценки'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $conn->prepare('DELETE FROM ratings WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Оценка не найдена'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['message' => 'Оценка удалена', 'id' => $id], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);