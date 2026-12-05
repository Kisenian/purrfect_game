<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$is_logged_in = isLoggedIn();
$user = getCurrentUser(); // Получаем данные пользователя для отображения аватарки
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <title>Game Recommender API</title>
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
                <li><a href="ContactPage.html"><span><?= t('nav.contacts') ?></span></a></li>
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

    <div class="lucky-page">
        <div class="wish-me-luck">
            <h1 class="lucky-title"><?= t('lucky.title') ?></h1>

            <p class="lucky-subtitle">
                <?= t('lucky.subtitle') ?>
            </p>
            <button class="luck" id="luckBtn">
                <?= t('button.luck') ?>
            </button>
        </div>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>

    <script>
        document.getElementById('luckBtn').addEventListener('click', async function () {
            const btn = this;
            const originalText = btn.textContent;

            btn.disabled = true;
            btn.textContent = <?= json_encode(t('lucky.loading')) ?>;

            try {
                const response = await fetch('recommend.php');

                // Если пользователь не залогинен, наш API вернёт 401. Перенаправляем на вход.
                if (response.status === 401) {
                    window.location.href = 'LoginPage.php?redirect=index.php';
                    return;
                }

                const data = await response.json();

                if (data.error) {
                    alert(data.error);
                    btn.textContent = originalText;
                    btn.disabled = false;
                    return;
                }

                window.location.href = `GamePage.php?id=${data.main.id}`;

            } catch (error) {
                console.error('Ошибка:', error);
                alert(<?= json_encode(t('lucky.request_error')) ?>);
                btn.textContent = originalText;
                btn.disabled = false;
            }
        });
    </script>
</body>

</html>