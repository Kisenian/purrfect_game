<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

// Если пользователь уже вошёл, перенаправляем его в профиль
if (isLoggedIn()) {
    header("Location: AccountPage.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $display_name = trim($_POST['display_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Базовая валидация
    if (empty($email) || empty($username) || empty($display_name) || empty($password) || empty($confirm_password)) {
        $error = "Все поля обязательны для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Некорректный формат Email";
    } elseif ($password !== $confirm_password) {
        $error = "Пароли не совпадают";
    } elseif (strlen($password) < 6) {
        $error = "Пароль должен быть не менее 6 символов";
    } else {
        // 2. Проверка уникальности ТОЛЬКО для логина и email
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Уточняем, что именно занято, для лучшего UX
            $check_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check_user->bind_param("s", $username);
            $check_user->execute();

            if ($check_user->get_result()->num_rows > 0) {
                $error = "Этот логин (username) уже занят. Выберите другой.";
            } else {
                $error = "Этот Email уже зарегистрирован. Попробуйте войти.";
            }
        } else {
            // 3. Всё отлично! Хешируем пароль и создаём пользователя
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Вставляем email, username, display_name и password_hash (avatar пока NULL)
            $stmt = $conn->prepare("INSERT INTO users (email, username, display_name, password_hash) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $email, $username, $display_name, $password_hash);

            if ($stmt->execute()) {
                // Успешная регистрация -> перенаправляем на страницу входа
                header("Location: LoginPage.php?registered=1");
                exit();
            } else {
                $error = "Ошибка при регистрации. Попробуйте позже.";
                error_log("DB Registration Error: " . $conn->error);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <!-- Упрощённый навбар для страниц авторизации -->
    <nav class="navigation-bar">
        <div class="nav-top">
            <div class="search-bar">Мяу</div>
            <ul>
                <li><a href="index.php"><span>Во что поиграть?</span></a></li>
                <li><a href="ListPage.php"><span>Список игр</span></a></li>
            </ul>
        </div>
    </nav>

    <div class="login-form"
        style="max-width: 450px; margin: 50px auto; padding: 40px; background: rgba(255,255,255,0.05); border-radius: 16px; text-align: center; color: var(--fill-color);">
        <h2>Создать аккаунт</h2>

        <?php if ($error): ?>
            <div class="error"
                style="color: #ff6b6b; margin-bottom: 16px; padding: 10px; background: rgba(255,0,0,0.1); border-radius: 8px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="email" name="email" placeholder="Email" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="text" name="username" placeholder="Логин (уникальный, латиница, без пробелов)" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <!-- НОВОЕ ПОЛЕ: Отображаемое имя -->
            <input type="text" name="display_name"
                placeholder="Отображаемое имя (никнейм, можно с пробелами и эмодзи 😺)" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="password" name="password" placeholder="Пароль (мин. 6 символов)" required minlength="6"
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="password" name="confirm_password" placeholder="Повторите пароль" required minlength="6"
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <button type="submit" class="luck" style="width: 100%; margin-top: 8px;">Зарегистрироваться</button>
        </form>

        <p style="margin-top: 24px; color: #aaa; font-size: 14px;">
            Уже есть аккаунт? <a href="LoginPage.php"
                style="color: var(--accent); text-decoration: none; font-weight: 600;">Войти</a>
        </p>
    </div>
</body>

</html>