<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$is_logged_in = isLoggedIn();
$user = getCurrentUser(); // Добавили, чтобы избежать ошибки в getAvatarUrl
?>
<!DOCTYPE html>
<html lang="ru">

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

    <div class="lang-switcher">
        <button class="lang-btn" id="langBtn">
            <span class="lang-text">EN</span>
        </button>
        <button id="themeToggle" class="theme-btn">?</button>
    </div>

    <div class="lucky-page">
        <div class="wish-me-luck">
            <h1 class="lucky-title"><?= t('lucky.title') ?? 'Ищешь замуррчательную игру?' ?></h1>

            <p class="lucky-subtitle">
                <?= t('lucky.subtitle') ?? 'Нажми на кнопку, и мы подберём для тебя идеальный геймплей на основе твоих предпочтений.' ?>
            </p>
            <button class="luck" id="luckBtn">
                <?= t('button.luck') ?? 'Мне повезёт!' ?>
            </button>
        </div>
    </div>

    <script>
        function getCookie(name) {
            const value = `; ${document.cookie}`;
            const parts = value.split(`; ${name}=`);
            if (parts.length === 2) return parts.pop().split(';').shift();
            return null;
        }

        const languages = ['en', 'ru', 'ja'];
        const currentLang = getCookie('lang') || 'ru';
        let currentIndex = languages.indexOf(currentLang);
        if (currentIndex === -1) currentIndex = 0;

        const langBtn = document.getElementById('langBtn');
        const langText = langBtn.querySelector('.lang-text');
        langText.textContent = currentLang.toUpperCase();

        langBtn.addEventListener('click', function () {
            currentIndex = (currentIndex + 1) % languages.length;
            const nextLang = languages[currentIndex];

            langText.classList.add('exit');
            setTimeout(() => {
                langText.textContent = nextLang.toUpperCase();
                langText.classList.remove('exit');
                langText.classList.add('enter');
                void langText.offsetWidth;
                langText.classList.remove('enter');

                document.cookie = `lang=${nextLang};path=/;max-age=${60 * 60 * 24 * 30};SameSite=Lax`;
                setTimeout(() => window.location.reload(), 100);
            }, 400);
        });

        const savedTheme = getCookie('theme');
        if (savedTheme === 'light') {
            document.body.classList.add('light-theme');
            document.getElementById('themeToggle').textContent = '!';
        }

        document.getElementById('themeToggle').addEventListener('click', function () {
            document.body.classList.toggle('light-theme');
            if (document.body.classList.contains('light-theme')) {
                this.textContent = '!';
                document.cookie = "theme=light;path=/;max-age=" + (60 * 60 * 24 * 30);
            } else {
                this.textContent = '?';
                document.cookie = "theme=dark;path=/;max-age=" + (60 * 60 * 24 * 30);
            }
        });

        document.getElementById('luckBtn').addEventListener('click', async function () {
            const btn = this;
            const originalText = btn.textContent;

            btn.disabled = true;
            btn.textContent = 'Ищем идеальную игру...';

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
                alert('Не удалось получить рекомендацию. Попробуйте позже.');
                btn.textContent = originalText;
                btn.disabled = false;
            }
        });
    </script>
</body>

</html>