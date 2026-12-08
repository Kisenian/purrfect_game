<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../app/Core/dp.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($method === 'GET') {
    if ($id !== null) {
        $stmt = $conn->prepare('SELECT id, username, email FROM users WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['error' => 'Такой айди не найден'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode($user, JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = $conn->query('SELECT id, username, email FROM users ORDER BY id');
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    echo json_encode($users, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (
        !isset($data['username']) || trim($data['username']) === '' ||
        !isset($data['email']) || trim($data['email']) === '' ||
        !isset($data['password']) || trim($data['password']) === ''
    ) {
        http_response_code(400);
        echo json_encode(['error' => "Не указан юзернейм, пароль или имейл"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $username = trim($data['username']);
    $email = trim($data['email']);
    $password = trim($data['password']);

    $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $username, $email, $password);

    if (!$stmt->execute()) {
        if ($conn->errno === 1062) {
            http_response_code(409);
            echo json_encode(['error' => 'Пользоватль с таким имейлом уже есть'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        http_response_code(500);
        echo json_encode(['error' => 'Ошибка создания пользователя'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(201);
    echo json_encode(['id' => $conn->insert_id, 'name' => $username, 'email' => $email], JSON_UNESCAPED_UNICODE);
    exit;
}


if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($id === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Укажите айди юзера'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (
        !isset($data['username']) || trim($data['username']) === '' ||
        !isset($data['email']) || trim($data['email']) === '' ||
        !isset($data['password']) || trim($data['password']) === ''
    ) {
        http_response_code(400);
        echo json_encode(['error' => "Не указан юзернейм, пароль или имейл"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $username = trim($data['username']);
    $email = trim($data['email']);
    $password = trim($data['password']);

    $stmt = $conn->prepare('UPDATE users SET username = ?, email = ?, password_hash = ? WHERE id = ?');
    $stmt->bind_param('sssi', $username, $email, $password, $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Пользователь не найден или изменений нет'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['id' => $id, 'name' => $username, 'email' => $email], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'DELETE') {
    if ($id === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Укажите ID пользователя'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $conn->prepare('DELETE FROM users WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Пользователь не найден'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['message' => 'Пользователь и связанные данные удалены', 'id' => $id], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);