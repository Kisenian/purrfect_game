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

// Текущая аватарка для превью
$currentAvatar = !empty($user['avatar']) ? '/uploads/avatars/' . htmlspecialchars($user['avatar']) : '/images/interface/default-avatar.png';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_display_name = trim($_POST['display_name'] ?? $user['display_name']);
    $new_username = trim($_POST['username'] ?? $user['username']);
    $update_avatar = false;
    $new_avatar_name = $user['avatar'];

    // Обработка загрузки нового аватара, если файл был выбран
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar'];

        if ($file['size'] > 2 * 1024 * 1024) {
            $message = t('profile.avatar_too_large');
            $messageType = 'error';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];

            if (!isset($allowed[$mime]) || !getimagesize($file['tmp_name'])) {
                $message = t('profile.avatar_type_error');
                $messageType = 'error';
            } else {
                $new_avatar_name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $update_avatar = true;
            }
        }
    }

    // Если ошибок загрузки файла не было, обновляем данные
    if ($messageType !== 'error') {
        // Проверяем уникальность логина, если он был изменён
        if ($new_username !== $user['username']) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->bind_param("si", $new_username, $user['id']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $message = t('profile.username_taken');
                $messageType = 'error';
            }
        }

        if ($messageType !== 'error') {
            $stmt = $conn->prepare("UPDATE users SET display_name = ?, username = ?, avatar = ? WHERE id = ?");
            $stmt->bind_param("sssi", $new_display_name, $new_username, $new_avatar_name, $user['id']);

            if ($stmt->execute()) {
                // Если аватар был заменён, переносим файл и удаляем старый
                if ($update_avatar) {
                    $uploadDir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $new_avatar_name);

                    $oldPath = $uploadDir . $user['avatar'];
                    if (!empty($user['avatar']) && preg_match('/^[a-f0-9]{32}\.(png|jpg|webp|gif)$/', $user['avatar']) && file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }

                // Обновляем данные в сессии
                $_SESSION['display_name'] = $new_display_name;
                $_SESSION['username'] = $new_username;
                $_SESSION['avatar'] = $new_avatar_name;

                header('Location: AccountPage.php?updated=1');
                exit();
            } else {
                $message = t('profile.save_error');
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="utf-8">
    <title><?= t('profile.title') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Zen+Old+Mincho&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <nav class="navigation-bar">
        <div class="nav-top">
            <div class="nav-logo">
                <img src="/images/interface/logo.png" alt="Purrfect Game Logo">
            </div>
            <ul>
                <li><a href="index.php"><span><?= t('nav.home') ?></span></a></li>
                <li><a href="ListPage.php"><span><?= t('nav.list') ?></span></a></li>
                <li><a href="ContactPage.php"><span><?= t('nav.contacts') ?></span></a></li>
            	</ul>
        </div>
        <div class="nav-bottom">
            <div class="user-avatar">
                <a href="AccountPage.php">
                    <img height="40" width="40" src="<?= $currentAvatar ?>" alt="avatar">
                </a>
            </div>
        </div>
    </nav>

    <div class="lucky-page">
        <div class="upload-card" style="max-width: 500px;">
            <h2><?= t('profile.title') ?></h2>

            <?php if ($message): ?>
                <p class="upload-message <?= $messageType ?>"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 16px; text-align: left;">

                <div>
                    <label style="color: #aaa; font-size: 14px;"><?= t('profile.display_name') ?></label>
                    <input type="text" name="display_name" value="<?= htmlspecialchars($user['display_name'] ?: $user['username']) ?>" required
                        style="width: 100%; box-sizing: border-box;">
                </div>

                <div>
                    <label style="color: #aaa; font-size: 14px;"><?= t('profile.username') ?></label>
                    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required
                        style="width: 100%; box-sizing: border-box;">
                </div>

                <div>
                    <label style="color: #aaa; font-size: 14px;"><?= t('profile.avatar') ?></label>
                    <div class="avatar-preview" style="margin: 12px auto;">
                        <img id="previewImage" src="<?= $currentAvatar ?>" alt="avatar">
                    </div>
                    <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp,image/gif"
                        style="color: var(--fill-color); font-size: 14px;">
                    <p class="upload-hint" style="text-align: center;"><?= t('profile.avatar_format_hint') ?></p>
                </div>

                <button type="submit" class="luck" style="width: 100%; margin-top: 8px;"><?= t('profile.save') ?></button>
            </form>

            <a href="AccountPage.php" class="back-link" style="display: block; text-align: center; margin-top: 20px;"><?= t('profile.back_to_profile') ?></a>
        </div>
    </div>

    <script>
        // Предпросмотр выбранного аватара перед загрузкой
        const input = document.getElementById('avatarInput');
        const preview = document.getElementById('previewImage');
        input.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (event) => { preview.src = event.target.result; };
                reader.readAsDataURL(file);
            }
        });
    </script>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>
