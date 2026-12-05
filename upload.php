<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$is_logged_in = isLoggedIn();
requireLogin();
$user = getCurrentUser();

$message = '';
$messageType = '';

// Обработка загрузки аватарки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Ошибка загрузки файла';
        $messageType = 'error';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $message = 'Максимальный размер — 2 МБ';
        $messageType = 'error';
    } else {
        // Проверяем реальный MIME-тип по содержимому (не доверяем клиенту!)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        if (!isset($allowed[$mime]) || !getimagesize($file['tmp_name'])) {
            $message = 'Разрешены только PNG, JPG, WEBP или GIF';
            $messageType = 'error';
        } else {
            // Случайное имя файла
            $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $uploadDir = __DIR__ . '/uploads/avatars/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                // Удаляем старую аватарку
                if (!empty($user['avatar'])) {
                    $oldPath = $uploadDir . $user['avatar'];
                    if (file_exists($oldPath) && preg_match('/^[a-f0-9]{32}\.(png|jpg|webp|gif)$/', $user['avatar'])) {
                        unlink($oldPath);
                    }
                }

                // Обновляем БД
                $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->bind_param("si", $newName, $user['id']);
                $stmt->execute();

                // Обновляем сессию, чтобы навбар сразу показал новую аватарку
                $_SESSION['avatar'] = $newName;

                // Редирект на профиль
                header('Location: AccountPage.php?updated=1');
                exit();
            } else {
                $message = 'Не удалось сохранить файл';
                $messageType = 'error';
            }
        }
    }
}

// Текущая аватарка для превью
$currentAvatar = !empty($user['avatar']) ? '/uploads/avatars/' . $user['avatar'] : '/images/interface/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <title>Сменить аватарку</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <nav class="navigation-bar">
        <div class="nav-top">
            <div class="search-bar">Мяу</div>
            <ul>
                <li><a href="index.php"><span>Во что поиграть?</span></a></li>
                <li><a href="ListPage.php"><span>Список игр</span></a></li>
                <li><a href="ContactPage.html"><span>Контакты</span></a></li>
            </ul>
        </div>
        <div class="nav-bottom">
            <div class="user-avatar">
                <a href="AccountPage.php">
                    <img height="40" width="40" src="<?= htmlspecialchars($currentAvatar) ?>" alt="avatar">
                </a>
            </div>
            <div><a href="RulesPage.html">README</a></div>
        </div>
    </nav>

    <div class="lucky-page">
        <div class="upload-card">
            <h2>Сменить аватарку</h2>

            <?php if ($message): ?>
                <p class="upload-message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <!-- Превью текущей аватарки -->
            <div class="avatar-preview">
                <img id="previewImage" src="<?= htmlspecialchars($currentAvatar) ?>" alt="avatar">
            </div>

            <form method="POST" enctype="multipart/form-data" id="avatarForm">
                <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp,image/gif"
                    required>
                <p class="upload-hint">PNG, JPG, WEBP или GIF, до 2 МБ</p>
                <button type="submit" class="luck">Загрузить</button>
            </form>

            <a href="AccountPage.php" class="back-link">← Вернуться к профилю</a>
        </div>
    </div>

    <script>
        // Превью аватарки перед загрузкой
        const input = document.getElementById('avatarInput');
        const preview = document.getElementById('previewImage');

        input.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    preview.src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>

</html>