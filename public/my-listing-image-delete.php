<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$config = require __DIR__.'/../config/config.php';
$uploadsDir = rtrim($config['app']['uploads_dir'],'/');

$id = intval($_GET['id'] ?? 0);
$listing_id = intval($_GET['listing_id'] ?? 0);
if(!$id || !$listing_id) redirect('my-listings.php');

// Verificamos que la imagen pertenezca a un listing del usuario
$st = db()->prepare("
  SELECT li.id, li.path, li.is_cover 
  FROM listing_images li 
  JOIN listings l ON l.id = li.listing_id
  WHERE li.id=? AND li.listing_id=? AND l.user_id=?");
$st->execute([$id, $listing_id, $u['id']]);
$img = $st->fetch(PDO::FETCH_ASSOC);
if(!$img) redirect('my-listings.php');

// Borramos archivo
$filepath = $uploadsDir.'/'.$img['path'];
if(is_file($filepath)) @unlink($filepath);

// Borramos DB
db()->prepare("DELETE FROM listing_images WHERE id=?")->execute([$id]);

// Si borramos portada, asignar otra portada si existe
if($img['is_cover']){
  db()->prepare("UPDATE listing_images SET is_cover=1 WHERE listing_id=? ORDER BY id ASC LIMIT 1")->execute([$listing_id]);
}

redirect('my-listing-images.php?listing_id='.$listing_id);
