<?php
require_once __DIR__ . '/../../i18n/i18n.php';
require_once __DIR__ . '/../Core/dp.php';
require_once __DIR__ . '/../Core/session_handler.php';
require_once __DIR__ . '/../Core/auth.php';

$is_logged_in = isLoggedIn();
requireLogin();
$user = getCurrentUser();

// Формируем правильный путь к аватарке
$avatarUrl = !empty($user['avatar']) ? '/uploads/avatars/' . htmlspecialchars($user['avatar']) : '/images/interface/default-avatar.png';

// Получаем оценённые игры пользователя
$stmt = $conn->prepare("
    SELECT g.*, r.score, r.is_favorite
    FROM ratings r
    JOIN games g ON r.game_id = g.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$rated_games = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="utf-8">
    <title><?= t('account.title') ?> - <?= htmlspecialchars($user['username']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Zen+Old+Mincho&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/style.css">
</head>

<body>
    <nav class="navigation-bar">
        <div class="nav-top">
            <div class="nav-logo">
                <img src="/images/interface/logo.png" alt="Purrfect Game Logo">
            </div>
            <ul>
                <li><a href="/"><span><?= t('nav.home') ?></span></a></li>
                <li><a href="/catalog"><span><?= t('nav.list') ?></span></a></li>
                <li><a href="/contacts"><span><?= t('nav.contacts') ?></span></a></li>
            </ul>
        </div>

        <div class="nav-bottom">
            <div class="user-avatar">
                <?php if ($is_logged_in): ?>
                    <a href="/account">
                        <img height="40" width="40"
                            src="<?= !empty($user['avatar']) ? '/uploads/avatars/' . htmlspecialchars($user['avatar']) : '/images/interface/default-avatar.png' ?>"
                            alt="avatar">
                    </a>
                <?php else: ?>
                    <a href="/login">
                        <img height="40" width="40" src="/images/interface/default-avatar.png" alt="login">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="profile-page-container">
        <div class="profile-card">
            <a href="/logout" class="logout-btn" title="<?= t('account.logout') ?>">
                <img src="/images/interface/exit.png" alt="<?= t('account.logout') ?>" class="logout-icon">
            </a>

            <div class="profile-avatar-wrapper">
                <img src="<?= $avatarUrl ?>" alt="avatar" class="profile-avatar">
            </div>

            <!-- Имя пользователя с кнопкой редактирования -->
            <!-- Имя пользователя с кнопкой редактирования -->
            <h1 class="profile-username">
                <?= htmlspecialchars($user['display_name']) ?>
                <a href="/profile/edit" class="edit-profile-btn" title="<?= t('account.edit_profile') ?>">
                    <!-- SVG иконка карандаша -->
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </a>
            </h1>

            <!-- Статистика -->
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value"><?= count($rated_games) ?></div>
                    <div class="stat-label"><?= t('account.rated_games') ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= count(array_filter($rated_games, fn($g) => $g['is_favorite'])) ?></div>
                    <div class="stat-label"><?= t('account.favorites') ?></div>
                </div>
            </div>
        </div>

        <!-- Оценённые игры -->
        <?php if (!empty($rated_games)): ?>
            <div class="rated-games-section">
                <h2 class="rated-games-title"><?= t('account.rated_games_title') ?></h2>
                <div class="rated-games-grid">
                    <?php foreach ($rated_games as $game): ?>
                        <?php
                        $gameImage = !empty($game['image']) ? '/images/games/' . htmlspecialchars($game['image']) : '/Picture1.jpg';
                        $isPerfect = $game['score'] == 10;
                        ?>
                        <a href="/game/<?= $game['id'] ?>"
                            class="rated-game-card <?= $isPerfect ? 'perfect-score' : '' ?>">
                            <div class="rated-game-image">
                                <img src="<?= $gameImage ?>" alt="<?= htmlspecialchars($game['title']) ?>">
                                <div class="score-badge"><?= $game['score'] ?>/10</div>
                            </div>
                            <div class="rated-game-info">
                                <div class="rated-game-title"><?= htmlspecialchars($game['title']) ?></div>
                                <div class="rated-game-meta">
                                    <?= htmlspecialchars($game['genre']) ?> · <?= htmlspecialchars($game['release_year']) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-rated-games">
                <p><?= t('account.no_rated_games') ?></p>
                <a href="/catalog" class="explore-btn"><?= t('account.explore_games') ?></a>
            </div>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/../../i18n/ui.php'; ?>
</body>

</html>