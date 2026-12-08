<?php

function requireLogin()
{
    if (!isset($_SESSION['is_logged_in']) || !$_SESSION['is_logged_in']) {
        // Используем оригинальный путь (nginx передаёт его в X-Original-URI)
        $current_url = $_SERVER['HTTP_X_ORIGINAL_URI'] ?? $_SERVER['REQUEST_URI'];
        header("Location: /login?redirect=" . urlencode($current_url));
        exit();
    }
}

function isLoggedIn()
{
    return isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'];
}

function getCurrentUser()
{
    if (!isLoggedIn())
        return null;
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'display_name' => $_SESSION['display_name'] ?? $_SESSION['username'] ?? 'Unidentified',
        'avatar' => $_SESSION['avatar'] ?? null,
    ];
}

function getAvatarUrl($user)
{
    return !empty($user['avatar'])
        ? '/images/avatars/' . $user['avatar']
        : '/images/interface/default-avatar.png';
}