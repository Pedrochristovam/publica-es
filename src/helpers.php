<?php
declare(strict_types=1);

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function parse_json_body(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function base_url(): string
{
    $config = require __DIR__ . '/../config/config.php';
    return $config['app']['base_url'];
}

function sanitize_text(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
