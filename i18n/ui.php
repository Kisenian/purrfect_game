<?php
/*
 * Общий блок управления языком и темой.
 * Выводит переключатели языка и темы вместе со скриптом их настройки.
 */
?>
<div class="lang-switcher">
    <button class="lang-btn" id="langBtn" title="<?= t('lang.switch') ?>">
        <span class="lang-text">EN</span>
    </button>
    <button id="themeToggle" class="theme-btn" title="<?= t('theme.toggle') ?>">
        <svg class="theme-icon theme-icon-sun" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="5"></circle>
            <line x1="12" y1="1" x2="12" y2="3"></line>
            <line x1="12" y1="21" x2="12" y2="23"></line>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
            <line x1="1" y1="12" x2="3" y2="12"></line>
            <line x1="21" y1="12" x2="23" y2="12"></line>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
        </svg>
        <svg class="theme-icon theme-icon-moon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
        </svg>
    </button>
</div>

<script>
    (function () {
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
        }

        function updateThemeIcon() {
            const isLight = document.body.classList.contains('light-theme');
            document.getElementById('themeToggle').classList.toggle('active', isLight);
        }

        document.getElementById('themeToggle').addEventListener('click', function () {
            document.body.classList.toggle('light-theme');
            const isLight = document.body.classList.contains('light-theme');
            document.cookie = "theme=" + (isLight ? 'light' : 'dark') + ";path=/;max-age=" + (60 * 60 * 24 * 30);
            updateThemeIcon();
        });

        updateThemeIcon();
    })();
</script>
