<?php
function db(): PDO {
  static $pdo;
  if ($pdo) return $pdo;
  $c = require __DIR__ . '/../config/config.php';
  $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['db']['host'], $c['db']['port'], $c['db']['name'], $c['db']['charset']);
  $pdo = new PDO($dsn, $c['db']['user'], $c['db']['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}
