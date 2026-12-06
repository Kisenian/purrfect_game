<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$is_logged_in = isLoggedIn();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('nav.contacts') ?> - Game Recommender</title>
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
                <?php if ($is_logged_in): ?>
                    <a href="AccountPage.php">
                        <img height="40" width="40"
                            src="<?= !empty($user['avatar']) ? '/uploads/avatars/' . htmlspecialchars($user['avatar']) : '/images/interface/default-avatar.png' ?>"
                            alt="avatar">
                    </a>
                <?php else: ?>
                    <a href="LoginPage.php">
                        <img height="40" width="40" src="/images/interface/default-avatar.png" alt="login">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="profile-page-container">
        <div class="profile-card" style="text-align: left;">
            <h2 class="recommendations-title"><?= t('contacts.about_title') ?></h2>
            <p class="just-text"><?= t('contacts.about_text') ?></p>

            <h2 class="recommendations-title"><?= t('contacts.how_title') ?></h2>
            <ul class="just-text">
                <li><?= t('contacts.how_item1') ?></li>
                <li><?= t('contacts.how_item2') ?></li>
                <li><?= t('contacts.how_item3') ?></li>
                <li><?= t('contacts.how_item4') ?></li>
                <li><?= t('contacts.how_item5') ?></li>
            </ul>

            <h2 class="recommendations-title"><?= t('contacts.contact_title') ?></h2>
            <p class="just-text">
                <?= t('contacts.repo') ?>:
                <a href="https://github.com/Kisenian" style="color: var(--accent);">Kisenian on GitHub</a>
            </p>
        </div>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>
