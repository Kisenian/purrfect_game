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

    // Базовая валидация полей формы
    if (empty($email) || empty($username) || empty($display_name) || empty($password) || empty($confirm_password)) {
        $error = t('register.all_fields_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('register.invalid_email');
    } elseif ($password !== $confirm_password) {
        $error = t('register.passwords_mismatch');
    } elseif (strlen($password) < 6) {
        $error = t('register.password_too_short');
    } else {
        // Проверка уникальности логина и email
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Уточняем, что именно занято, для понятного сообщения
            $check_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $check_user->bind_param("s", $username);
            $check_user->execute();

            if ($check_user->get_result()->num_rows > 0) {
                $error = t('register.username_taken');
            } else {
                $error = t('register.email_taken');
            }
        } else {
            // Хешируем пароль и создаём пользователя
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (email, username, display_name, password_hash) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $email, $username, $display_name, $password_hash);

            if ($stmt->execute()) {
                // Успешная регистрация -> перенаправляем на страницу входа
                header("Location: LoginPage.php?registered=1");
                exit();
            } else {
                $error = t('register.registration_error');
                error_log("DB Registration Error: " . $conn->error);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <title><?= t('auth.register_title') ?></title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <!-- Упрощённый навбар для страниц авторизации -->
    <nav class="navigation-bar">
        <div class="nav-top">
            <div class="search-bar"><?= t('nav.meow') ?></div>
            <ul>
                <li><a href="index.php"><span><?= t('nav.home') ?></span></a></li>
                <li><a href="ListPage.php"><span><?= t('nav.list') ?></span></a></li>
            </ul>
        </div>
    </nav>

    <div class="login-form"
        style="max-width: 450px; margin: 50px auto; padding: 40px; background: rgba(255,255,255,0.05); border-radius: 16px; text-align: center; color: var(--fill-color);">
        <h2><?= t('auth.register_title') ?></h2>

        <?php if ($error): ?>
            <div class="error"
                style="color: #ff6b6b; margin-bottom: 16px; padding: 10px; background: rgba(255,0,0,0.1); border-radius: 8px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="email" name="email" placeholder="<?= t('register.email') ?>" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="text" name="username" placeholder="<?= t('register.username_placeholder') ?>" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="text" name="display_name" placeholder="<?= t('register.display_name_placeholder') ?>" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="password" name="password" placeholder="<?= t('register.password_placeholder') ?>" required minlength="6"
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <input type="password" name="confirm_password" placeholder="<?= t('register.confirm_password') ?>" required minlength="6"
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white;">

            <button type="submit" class="luck" style="width: 100%; margin-top: 8px;"><?= t('register.submit') ?></button>
        </form>

        <p style="margin-top: 24px; color: #aaa; font-size: 14px;">
            <?= t('auth.have_account') ?> <a href="LoginPage.php"
                style="color: var(--accent); text-decoration: none; font-weight: 600;"><?= t('auth.login_link') ?></a>
        </p>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>
