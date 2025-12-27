<?php
function base_url(string $path = ''): string {
  $c = require __DIR__ . '/../config/config.php';
  return rtrim($c['app']['base_url'], '/') . '/' . ltrim($path, '/');
}

function redirect(string $to): void { header('Location: ' . $to); exit; }

function csrf_token(): string {
  $c = require __DIR__ . '/../config/config.php';
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }
  return hash_hmac('sha256', $_SESSION['csrf'], $c['security']['csrf_key']);
}

function csrf_check(string $token): bool { return hash_equals(csrf_token(), $token); }

function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function sanitize(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
