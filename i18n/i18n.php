<?php
$allowedLanguages = ['ru', 'en', 'ja'];

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLanguages)) {
    $lang = $_GET['lang'];
    setcookie('lang', $lang, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
    ]);
} elseif (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], $allowedLanguages)) {
    $lang = $_COOKIE['lang'];
} else {
    $lang = 'ru';
}

$translations = require __DIR__ . "/$lang.php";

function t($key)
{
    global $translations;

    $keys = explode('.', $key);
    $value = $translations;

    foreach ($keys as $k) {
        if (isset($value[$k])) {
            $value = $value[$k];
        } else {
            return $key;
        }
    }

    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}