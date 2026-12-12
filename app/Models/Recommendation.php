<?php
/**
 * Библиотека рекомендаций игр
 */

function getRecommendations($user_id, $conn, $exclude_game_id = null, $count = 4)
{
    $games = getAvailableGames($user_id, $conn, $exclude_game_id);
    if (empty($games))
        return [];

    $genreWeights = getGenreWeights($user_id, $conn);
    $weightedGames = calculateWeights($games, $genreWeights);

    // Главная рекомендация — взвешенная рулетка
    $mainGame = weightedRandom($weightedGames);
    if (!$mainGame)
        return [];

    $result = [$mainGame];

    // Дополнительные — случайный выбор из оставшихся
    $remainingGames = array_filter($games, fn($g) => $g['id'] !== $mainGame['id']);
    shuffle($remainingGames);
    $remainingGames = array_slice($remainingGames, 0, $count - 1);

    return array_merge($result, $remainingGames);
}

function getAvailableGames($user_id, $conn, $exclude_game_id = null)
{
    // Исключаем ЛЮБЫЕ уже оценённые пользователем игры (не только любимые/избранные):
    // задачи рулетки — предлагать то, что пользователь ещё не оценил
    $stmt = $conn->prepare("SELECT game_id FROM ratings WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $ratedIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'game_id');

    $excludeIds = $ratedIds;
    if ($exclude_game_id) {
        $excludeIds[] = $exclude_game_id;
    }

    if (empty($excludeIds)) {
        return $conn->query("SELECT * FROM games")->fetch_all(MYSQLI_ASSOC);
    }

    $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
    $types = str_repeat('i', count($excludeIds));

    $stmt = $conn->prepare("SELECT * FROM games WHERE id NOT IN ($placeholders)");
    $stmt->bind_param($types, ...$excludeIds);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getGenreWeights($user_id, $conn)
{
    $stmt = $conn->prepare("
        SELECT g.genre, AVG(r.score) as avg_score
        FROM ratings r
        JOIN games g ON r.game_id = g.id
        WHERE r.user_id = ?
        GROUP BY g.genre
        HAVING avg_score >= 4
        ORDER BY avg_score DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $weights = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $stat) {
        $weights[$stat['genre']] = (float) $stat['avg_score'];
    }
    return $weights;
}

function calculateWeights($games, $genreWeights)
{
    $weightedGames = [];
    foreach ($games as $game) {
        $genre = $game['genre'];
        $weight = isset($genreWeights[$genre]) ? $genreWeights[$genre] : 5.5;
        $weight += mt_rand(-10, 10) / 10;
        $weight = max(0.1, $weight);

        $weightedGames[] = ['game' => $game, 'weight' => $weight];
    }
    return $weightedGames;
}

function weightedRandom($weightedGames)
{
    if (empty($weightedGames))
        return null;

    $totalWeight = array_sum(array_column($weightedGames, 'weight'));
    $random = mt_rand() / mt_getrandmax() * $totalWeight;

    $cumulative = 0;
    foreach ($weightedGames as $item) {
        $cumulative += $item['weight'];
        if ($random <= $cumulative) {
            return $item['game'];
        }
    }

    return $weightedGames[0]['game'];
}