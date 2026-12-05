<?php
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

requireLogin();

$stmt = $conn->prepare("SELECT filename FROM user_files WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$files = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Мои файлы</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="lucky-page">
        <div class="profile-card" style="padding: 40px;">
            <h2>Мои загруженные PDF</h2>
            <ul style="list-style: none; padding: 0; text-align: left;">
                <?php foreach ($files as $file): ?>
                    <li style="margin: 10px 0;">
                        <a href="download.php?file=<?= urlencode($file['filename']) ?>" style="color: var(--fill-color);">
                            <?= htmlspecialchars($file['filename']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="upload.php" style="color: var(--accent);">← Загрузить ещё</a>
        </div>
    </div>
</body>

</html>