<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($login_input) || empty($password)) {
        $error = t('auth.fill_fields');
    } else {
        // Ищем пользователя по логину ИЛИ по email
        $stmt = $conn->prepare("SELECT id, username, display_name, avatar, password_hash FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();
        $u = $result->fetch_assoc();

        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true); // Защита от фиксации сессии

            $_SESSION['is_logged_in'] = true;
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['username'] = $u['username'];
            $_SESSION['display_name'] = $u['display_name'] ?: $u['username'];
            $_SESSION['avatar'] = $u['avatar'];

            $redirect = $_GET['redirect'] ?? 'index.php';
            header("Location: $redirect");
            exit();
        } else {
            $error = t('auth.invalid_credentials');
        }
    }
}

// Показываем сообщение об успешной регистрации, если пользователь пришёл с RegisterPage
$success = isset($_GET['registered']) ? t('auth.register_success') : '';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <title><?= t('auth.login_title') ?></title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="login-form"
        style="max-width: 400px; margin: 80px auto; padding: 40px; background: rgba(255,255,255,0.05); border-radius: 16px; text-align: center; color: var(--fill-color);">
        <h2><?= t('auth.login_title') ?></h2>

        <?php if ($error): ?>
            <div
                style="color: #ff6b6b; margin-bottom: 16px; padding: 10px; background: rgba(255,0,0,0.1); border-radius: 8px; font-size: 14px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div
                style="color: #2ecc71; margin-bottom: 16px; padding: 10px; background: rgba(46,204,113,0.1); border-radius: 8px; font-size: 14px;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="text" name="login" placeholder="<?= t('auth.login_or_email') ?>" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white; outline: none;">

            <input type="password" name="password" placeholder="<?= t('auth.password') ?>" required
                style="padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.2); color: white; outline: none;">

            <button type="submit" class="luck" style="width: 100%; margin-top: 8px;"><?= t('auth.login_btn') ?></button>
        </form>

        <p style="margin-top: 24px; color: #aaa; font-size: 14px;">
            <?= t('auth.no_account') ?> <a href="RegistrationPage.php"
                style="color: var(--accent); text-decoration: none; font-weight: 600;"><?= t('auth.register_link') ?></a>
        </p>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>
