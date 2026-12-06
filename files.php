<?php
require_once __DIR__ . '/i18n/i18n.php';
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
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <title><?= t('files.title') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Zen+Old+Mincho&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="lucky-page">
        <div class="profile-card" style="padding: 40px;">
            <h2><?= t('files.my_pdfs') ?></h2>
            <ul style="list-style: none; padding: 0; text-align: left;">
                <?php foreach ($files as $file): ?>
                    <li style="margin: 10px 0;">
                        <a href="download.php?file=<?= urlencode($file['filename']) ?>" style="color: var(--fill-color);">
                            <?= htmlspecialchars($file['filename']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="upload.php" style="color: var(--accent);"><?= t('files.upload_more') ?></a>
        </div>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>
