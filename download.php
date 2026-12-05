<?php
require_once __DIR__ . '/api/dp.php';
require_once __DIR__ . '/api/session_handler.php';
require_once __DIR__ . '/api/auth.php';

requireLogin();

$filename = $_GET['file'] ?? '';
$filename = preg_replace('/[^a-zA-Z0-9_\.]/', '', $filename);

$filepath = __DIR__ . '/uploads/' . $filename;

if (file_exists($filepath) && mime_content_type($filepath) === 'application/pdf') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . basename($filepath) . '"');
    header('Content-Length: ' . filesize($filepath));

    readfile($filepath);
    exit;
} else {
    die("Файл не найден или доступ запрещен.");
}