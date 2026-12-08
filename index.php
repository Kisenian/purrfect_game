<?php
/**
 * Фронт-контроллер приложения (точка входа).
 * Инициализирует окружение и передаёт управление роутеру.
 */
require_once __DIR__ . '/app/Core/dp.php';
require_once __DIR__ . '/app/Core/session_handler.php';
require_once __DIR__ . '/app/Core/auth.php';
require_once __DIR__ . '/i18n/i18n.php';

require_once __DIR__ . '/app/Core/Router.php';

// Оригинальный путь (nginx передаёт его в заголовке X-Original-URI),
// чтобы роутер видел исходный URL даже после внутреннего редиректа на index.php.
$path = $_SERVER['HTTP_X_ORIGINAL_URI'] ?? $_SERVER['REQUEST_URI'];
$path = parse_url($path, PHP_URL_PATH);

$router = new Router(__DIR__);
$controller = $router->dispatch($path);

// Подключаем контроллер на глобальном уровне, чтобы ему были видны $conn, $lang и т.д.
if ($controller !== null) {
    require $controller;
} else {
    http_response_code(404);
    echo '404 — страница не найдена';
}
