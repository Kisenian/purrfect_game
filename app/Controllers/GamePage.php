<?php
require_once __DIR__ . '/../../i18n/i18n.php';
require_once __DIR__ . '/../Core/dp.php';
require_once __DIR__ . '/../Core/session_handler.php';
require_once __DIR__ . '/../Core/auth.php';
require_once __DIR__ . '/../Models/Recommendation.php';

$is_logged_in = isLoggedIn();
$user = getCurrentUser();

$game_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $conn->prepare("SELECT * FROM games WHERE id = ?");
$stmt->bind_param("i", $game_id);
$stmt->execute();
$result = $stmt->get_result();
$game = $result->fetch_assoc();

if (!$game) {
    die("<h1 style='color: var(--fill-color); text-align: center; margin-top: 50px;'>" . t('game.not_found') . " <a href='/catalog' style='color: var(--accent);'>" . t('game.back_to_list') . "</a></h1>");
}

$current_score = 0;
if ($is_logged_in) {
    $stmt = $conn->prepare("SELECT score FROM ratings WHERE user_id = ? AND game_id = ?");
    $stmt->bind_param("ii", $user['id'], $game_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rating = $result->fetch_assoc();
    $current_score = $rating ? (int) $rating['score'] : 0;
}

$imagePath = !empty($game['image']) ? '/images/games/' . htmlspecialchars($game['image']) : '/Picture1.jpg';

$user_scores = [];
if ($is_logged_in && isset($user['id'])) {
    $stmt_scores = $conn->prepare("SELECT game_id, score FROM ratings WHERE user_id = ?");
    $stmt_scores->bind_param("i", $user['id']);
    $stmt_scores->execute();
    $res_scores = $stmt_scores->get_result();
    while ($row = $res_scores->fetch_assoc()) {
        $user_scores[$row['game_id']] = $row['score'];
    }
}

$recommendations = [];
if ($is_logged_in) {
    $recommendations = getRecommendations($user['id'], $conn, $game_id, 3);
}

$similar_games = [];
$stmt = $conn->prepare("SELECT * FROM games WHERE genre = ? AND id != ? LIMIT 6");
$stmt->bind_param("si", $game['genre'], $game_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $similar_games[] = $row;
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($game['title']) ?></title>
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

    <div class="game-page-container">
        <div class="game-card">
            <div class="game-info">
                <h1 class="game-title"><?= htmlspecialchars($game['title']) ?></h1>
                <div class="game-meta">
                    <?= t('game.genre') ?>: <?= htmlspecialchars($game['genre']) ?> | <?= t('game.year') ?>:
                    <?= htmlspecialchars($game['release_year']) ?>
                </div>
                <p class="game-description"><?= nl2br(htmlspecialchars($game['description'])) ?></p>

                <div class="rating-section">
                    <h3 class="rating-title"><?= t('game.rate_title') ?></h3>
                    <div class="rating-area">
                        <div class="stars-container" id="starsContainer"
                            style="<?= $current_score === 10 ? 'opacity: 0; pointer-events: none;' : '' ?>">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <div class="star-wrapper" data-star="<?= $i ?>">
                                    <svg viewBox="0 0 24 24" class="star-outline">
                                        <path
                                            d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                    </svg>
                                    <div class="star-fill-container">
                                        <svg viewBox="0 0 24 24" class="star-fill">
                                            <path
                                                d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                        </svg>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>

                        <div class="heart-container" id="heartContainer"
                            style="<?= $current_score === 10 ? 'opacity: 1; transform: scale(1); pointer-events: auto;' : 'opacity: 0; transform: scale(0); pointer-events: none;' ?>">
                            <div class="permanent-heart" id="permanentHeart">
                                <svg viewBox="0 0 24 24" class="permanent-heart-svg">
                                    <path
                                        d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div class="rating-message" id="ratingMessage"></div>
                </div>
            </div>

            <div class="game-image">
                <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($game['title']) ?>">
            </div>
        </div>
    </div>

    <div class="game-page-bottom-container">
        <?php if (!empty($similar_games)): ?>
            <div class="similar-section">
                <h3 class="similar-title"><?= t('game.similar') ?></h3>
                <div class="rated-games-grid">
                    <?php foreach ($similar_games as $sim): ?>
                        <?php
                        $simScore = $user_scores[$sim['id']] ?? null;
                        $simImage = !empty($sim['image']) ? '/images/games/' . htmlspecialchars($sim['image']) : '/Picture1.jpg';
                        $isPerfect = ($simScore == 10);
                        ?>
                        <a href="/game/<?= $sim['id'] ?>"
                            class="rated-game-card <?= $isPerfect ? 'perfect-score' : '' ?>">
                            <div class="rated-game-image">
                                <img src="<?= $simImage ?>" alt="<?= htmlspecialchars($sim['title']) ?>">
                                <?php if ($simScore !== null): ?>
                                    <div class="score-badge"><?= $simScore ?>/10</div>
                                <?php endif; ?>
                            </div>
                            <div class="rated-game-info">
                                <div class="rated-game-title"><?= htmlspecialchars($sim['title']) ?></div>
                                <div class="rated-game-meta">
                                    <?= htmlspecialchars($sim['genre']) ?> · <?= htmlspecialchars($sim['release_year']) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($is_logged_in && !empty($recommendations)): ?>
            <div class="recommendations-section">
                <h3 class="recommendations-title"><?= t('game.recommendations') ?></h3>
                <div class="rated-games-grid">
                    <?php foreach ($recommendations as $rec): ?>
                        <?php
                        $recScore = $user_scores[$rec['id']] ?? null;
                        $recImage = !empty($rec['image']) ? '/images/games/' . htmlspecialchars($rec['image']) : '/Picture1.jpg';
                        $isPerfect = ($recScore == 10);
                        ?>
                        <a href="/game/<?= $rec['id'] ?>"
                            class="rated-game-card <?= $isPerfect ? 'perfect-score' : '' ?>">
                            <div class="rated-game-image">
                                <img src="<?= $recImage ?>" alt="<?= htmlspecialchars($rec['title']) ?>">
                                <?php if ($recScore !== null): ?>
                                    <div class="score-badge"><?= $recScore ?>/10</div>
                                <?php endif; ?>
                            </div>
                            <div class="rated-game-info">
                                <div class="rated-game-title"><?= htmlspecialchars($rec['title']) ?></div>
                                <div class="rated-game-meta">
                                    <?= htmlspecialchars($rec['genre']) ?> · <?= htmlspecialchars($rec['release_year']) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif (!$is_logged_in): ?>
            <div class="recommendations-section">
                <p class="recommendations-placeholder"><?= t('game.login_for_recs') ?></p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Передаем переводы в JavaScript
        const i18n = {
            your_rating: "<?= t('game.your_rating') ?>",
            error: "<?= t('game.error') ?>",
            save_failed: "<?= t('game.save_failed') ?>"
        };

        const gameId = <?= $game_id ?>;
        let currentScore = <?= $current_score ?>;
        const starsContainer = document.getElementById('starsContainer');
        const starWrappers = starsContainer.querySelectorAll('.star-wrapper');
        const heartContainer = document.getElementById('heartContainer');
        const permanentHeart = document.getElementById('permanentHeart');
        const ratingMessage = document.getElementById('ratingMessage');

        if (currentScore > 0 && currentScore < 10) {
            updateStarsDisplay(currentScore / 2);
        }

        let previewStars = 0;
        starWrappers.forEach((wrapper, index) => {
            wrapper.addEventListener('mousemove', (e) => {
                const rect = wrapper.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const starNumber = index + 1;
                previewStars = (x < rect.width / 2) ? (starNumber - 1) + 0.5 : starNumber;
                updateStarsDisplay(previewStars);
            });

            wrapper.addEventListener('mouseleave', () => {
                if (currentScore > 0 && currentScore < 10) {
                    updateStarsDisplay(currentScore / 2);
                } else {
                    resetStars();
                }
                previewStars = 0;
            });

            wrapper.addEventListener('click', async () => {
                if (previewStars === 0) return;
                const score = Math.round(previewStars * 2);
                try {
                    const formData = new FormData();
                    formData.append('game_id', gameId);
                    formData.append('score', score);
                    const response = await fetch('/api/rating', { method: 'POST', body: formData, credentials: 'same-origin' });
                    const data = await response.json();
                    if (data.success) {
                        // Запоминаем зафиксированную оценку, чтобы звёзды не сбрасывались
                        // при уводе мыши (mouseleave опирается на currentScore)
                        currentScore = data.score;
                        if (data.score === 10) {
                            animateStarsToHeart();
                        } else {
                            updateStarsDisplay(data.score / 2);
                            // Заменяем {score} на реальное число
                            ratingMessage.textContent = i18n.your_rating.replace('{score}', data.score);
                            ratingMessage.style.opacity = '1';
                            setTimeout(() => { ratingMessage.style.opacity = '0'; }, 3000);
                        }
                    } else {
                        alert(data.error || i18n.error);
                    }
                } catch (error) {
                    console.error('Ошибка:', error);
                    alert(i18n.save_failed);
                }
            });
        });

        permanentHeart.addEventListener('click', async () => {
            try {
                starsContainer.style.opacity = '1';
                starsContainer.style.pointerEvents = 'auto';
                void starsContainer.offsetWidth;

                const heartRect = heartContainer.getBoundingClientRect();
                const centerX = heartRect.left + heartRect.width / 2;
                const centerY = heartRect.top + heartRect.height / 2;

                starWrappers.forEach(star => {
                    const starRect = star.getBoundingClientRect();
                    const deltaX = centerX - (starRect.left + starRect.width / 2);
                    const deltaY = centerY - (starRect.top + starRect.height / 2);
                    star.style.transition = 'none';
                    star.style.transform = `translate(${deltaX}px, ${deltaY}px) scale(0)`;
                    star.style.opacity = '0';
                });

                void starsContainer.offsetWidth;

                heartContainer.style.opacity = '0';
                heartContainer.style.transform = 'scale(0)';
                heartContainer.style.pointerEvents = 'none';

                setTimeout(() => {
                    starWrappers.forEach((star, index) => {
                        star.style.transition = `transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) ${index * 0.05}s, opacity 0.3s ease ${index * 0.05}s`;
                        star.style.transform = 'translate(0, 0) scale(1)';
                        star.style.opacity = '1';
                    });
                }, 50);

                const formData = new FormData();
                formData.append('game_id', gameId);
                formData.append('action', 'reset');
                const response = await fetch('/api/rating', { method: 'POST', body: formData, credentials: 'same-origin' });
                const data = await response.json();
                if (data.success) {
                    setTimeout(() => location.reload(), 900);
                } else {
                    location.reload();
                }
            } catch (error) {
                console.error('Ошибка:', error);
                location.reload();
            }
        });

        function animateStarsToHeart() {
            const firstStar = starWrappers[0];
            const firstStarRect = firstStar.getBoundingClientRect();
            const centerX = firstStarRect.left + firstStarRect.width / 2;
            const centerY = firstStarRect.top + firstStarRect.height / 2;
            const deltas = [];

            starWrappers.forEach((star, index) => {
                const starRect = star.getBoundingClientRect();
                const deltaX = centerX - (starRect.left + starRect.width / 2);
                const deltaY = centerY - (starRect.top + starRect.height / 2);
                deltas.push({ deltaX, deltaY });
                const delay = (starWrappers.length - 1 - index) * 0.05;
                star.style.transition = `transform 0.6s ease ${delay}s`;
                star.style.transform = `translate(${deltaX}px, ${deltaY}px) scale(1)`;
            });

            setTimeout(() => {
                starWrappers.forEach((star, index) => {
                    const { deltaX, deltaY } = deltas[index];
                    star.style.transition = 'transform 0.3s ease-in, opacity 0.3s ease-in';
                    star.style.transform = `translate(${deltaX}px, ${deltaY}px) scale(0)`;
                    star.style.opacity = '0';
                });

                setTimeout(() => {
                    starsContainer.style.opacity = '0';
                    starsContainer.style.pointerEvents = 'none';
                    heartContainer.style.opacity = '1';
                    heartContainer.style.transform = 'scale(1)';
                    heartContainer.style.pointerEvents = 'auto';
                    setTimeout(() => location.reload(), 800);
                }, 300);
            }, 700);
        }

        function updateStarsDisplay(stars) {
            starWrappers.forEach((wrapper, index) => {
                const fillContainer = wrapper.querySelector('.star-fill-container');
                const starNumber = index + 1;
                if (stars >= starNumber) fillContainer.style.width = '100%';
                else if (stars >= starNumber - 0.5) fillContainer.style.width = '50%';
                else fillContainer.style.width = '0%';
            });
        }

        function resetStars() {
            starWrappers.forEach(wrapper => {
                wrapper.querySelector('.star-fill-container').style.width = '0%';
            });
        }
    </script>

    <?php require __DIR__ . '/../../i18n/ui.php'; ?>
</body>

</html>