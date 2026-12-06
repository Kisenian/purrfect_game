<?php
require_once __DIR__ . '/i18n/i18n.php';
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

$is_logged_in = isLoggedIn();
$user = getCurrentUser();
$avatarUrl = !empty($user['avatar']) ? '/uploads/avatars/' . htmlspecialchars($user['avatar']) : '/images/interface/default-avatar.png';

// 1. Получаем список всех уникальных жанров для выпадающего списка (по алфавиту)
$genresResult = $conn->query("SELECT DISTINCT genre FROM games WHERE genre IS NOT NULL AND genre != '' ORDER BY genre ASC");
$genres = $genresResult ? $genresResult->fetch_all(MYSQLI_ASSOC) : [];

// 2. Собираем параметры фильтрации из URL (GET-запрос)
$search = trim($_GET['search'] ?? '');
$year_from = trim($_GET['year_from'] ?? '');
$year_to = trim($_GET['year_to'] ?? '');
$selected_genre = trim($_GET['genre'] ?? '');

// 3. Формируем динамический SQL-запрос
$sql = "SELECT * FROM games WHERE 1=1";
$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND title LIKE ?";
    $params[] = "%" . $search . "%";
    $types .= "s";
}
if ($year_from !== '') {
    $sql .= " AND release_year >= ?";
    $params[] = (int) $year_from;
    $types .= "i";
}
if ($year_to !== '') {
    $sql .= " AND release_year <= ?";
    $params[] = (int) $year_to;
    $types .= "i";
}
if ($selected_genre !== '') {
    $sql .= " AND genre = ?";
    $params[] = $selected_genre;
    $types .= "s";
}

$sql .= " ORDER BY release_year DESC, title ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$games = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 4. Получаем оценки пользователя для бейджей
$user_scores = [];
if ($is_logged_in && isset($user['id'])) {
    $stmt_scores = $conn->prepare("SELECT game_id, score FROM ratings WHERE user_id = ?");
    $stmt_scores->bind_param("i", $user['id']);
    $stmt_scores->execute();
    $res = $stmt_scores->get_result();
    while ($row = $res->fetch_assoc()) {
        $user_scores[$row['game_id']] = $row['score'];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="UTF-8">
    <title><?= t('catalog.title') ?></title>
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
                        <img height="40" width="40" src="<?= $avatarUrl ?>" alt="avatar">
                    </a>
                <?php else: ?>
                    <a href="LoginPage.php">
                        <img height="40" width="40" src="/images/interface/default-avatar.png" alt="login">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- ЗАКРЕПЛЁННАЯ ПАНЕЛЬ УПРАВЛЕНИЯ -->
    <div class="catalog-controls">
        <div class="catalog-header-inner">
            <h2 class="catalog-title"><?= t('catalog.title') ?></h2>

            <form method="GET" action="ListPage.php" class="filter-form">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="<?= t('catalog.search_placeholder') ?>"
                        value="<?= htmlspecialchars($search) ?>" class="filter-input">
                </div>

                <div class="filter-group year-group">
                    <input type="number" name="year_from" placeholder="<?= t('catalog.year_from') ?>" min="1970"
                        max="2030" value="<?= htmlspecialchars($year_from) ?>" class="filter-input small-input">
                    <span class="filter-separator">—</span>
                    <input type="number" name="year_to" placeholder="<?= t('catalog.year_to') ?>" min="1970" max="2030"
                        value="<?= htmlspecialchars($year_to) ?>" class="filter-input small-input">
                </div>

                <div class="filter-group">
                    <select name="genre" class="filter-input">
                        <option value=""><?= t('catalog.all_genres') ?></option>
                        <?php foreach ($genres as $g): ?>
                            <option value="<?= htmlspecialchars($g['genre']) ?>" <?= $selected_genre === $g['genre'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['genre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="filter-btn apply"><?= t('catalog.apply') ?></button>
                    <a href="ListPage.php" class="filter-btn reset"><?= t('catalog.reset') ?></a>
                </div>
            </form>
        </div>
    </div>

    <!-- СЕТКА ИГР -->
    <div class="profile-page-container" style="padding-top: 20px;">
        <?php if (empty($games)): ?>
            <div class="no-rated-games" style="margin-top: 40px;">
                <p><?= t('catalog.not_found') ?></p>
                <a href="ListPage.php" class="explore-btn"><?= t('catalog.show_all') ?></a>
            </div>
        <?php else: ?>
            <div class="rated-games-grid">
                <?php foreach ($games as $game): ?>
                    <?php
                    $score = $user_scores[$game['id']] ?? null;
                    $imagePath = !empty($game['image']) ? '/images/games/' . htmlspecialchars($game['image']) : '/Picture1.jpg';
                    $isPerfect = ($score == 10);
                    ?>
                    <a href="GamePage.php?id=<?= $game['id'] ?>"
                        class="rated-game-card <?= $isPerfect ? 'perfect-score' : '' ?>">
                        <div class="rated-game-image">
                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($game['title']) ?>">
                            <?php if ($score !== null): ?>
                                <div class="score-badge"><?= $score ?>/10</div>
                            <?php endif; ?>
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
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/i18n/ui.php'; ?>
</body>

</html>