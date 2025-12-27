<?php
// Test rápido para comprobar BD y hash del admin
require_once __DIR__ . '/../api/bootstrap.php';

$email = 'admin@footy.local';
$plain = 'Admin123!';

echo "<pre>";
$config = require __DIR__ . '/../config/config.php';
echo "DB usada: " . $config['db']['name'] . "\n";

$stmt = db()->prepare('SELECT id,email,role,password_hash FROM users WHERE email=? LIMIT 1');
$stmt->execute([$email]);
$row = $stmt->fetch();

if (!$row) {
  echo "No se encontró el usuario: $email\n";
  exit;
}

echo "Usuario encontrado:\n";
print_r($row);

echo "\npassword_verify (Admin123!): ";
var_dump(password_verify($plain, $row['password_hash']));
