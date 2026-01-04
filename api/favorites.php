<?php
require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

// Chequear que el método sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
  exit;
}

// Usá tu función para obtener usuario actual
$u = current_user();
if (!$u) {
  http_response_code(403);
  echo json_encode(['ok' => false, 'error' => 'No logueado']);
  exit;
}

$user_id = (int)$u['id'];
$listing_id = isset($_POST['listing_id']) ? (int)$_POST['listing_id'] : 0;
$action = $_POST['action'] ?? '';

if ($listing_id < 1 || !in_array($action, ['add', 'remove'])) {
  http_response_code(400);
  echo json_encode(['ok'=>false, 'error'=>'Datos incorrectos']);
  exit;
}

if ($action === 'add') {
  db()->prepare("INSERT IGNORE INTO user_favorites (user_id, listing_id) VALUES (?,?)")
    ->execute([$user_id, $listing_id]);
  echo json_encode(['ok'=>true, 'fav'=>true]);
  exit;
}
if ($action === 'remove') {
  db()->prepare("DELETE FROM user_favorites WHERE user_id=? AND listing_id=?")
    ->execute([$user_id, $listing_id]);
  echo json_encode(['ok'=>true, 'fav'=>false]);
  exit;
}
