<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$TABLE = 'categories';
$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('categories.php');

// ¿Tiene anuncios asociados?
$cnt = db()->prepare("SELECT COUNT(*) FROM listings WHERE category_id=?");
$cnt->execute([$id]);
$used = (int)$cnt->fetchColumn();

if ($used > 0) {
  echo "❌ No se puede borrar: hay $used anuncio(s) usando esta categoría. Asignalos a otra categoría primero.";
  exit;
}

$st = db()->prepare("DELETE FROM {$TABLE} WHERE id=?");
$st->execute([$id]);
redirect('categories.php');
