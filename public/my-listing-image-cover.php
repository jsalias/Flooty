<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

$id = intval($_GET['id'] ?? 0);
$listing_id = intval($_GET['listing_id'] ?? 0);
if(!$id || !$listing_id) redirect('my-listings.php');

// Verifico que la imagen sea del listing del usuario
$st = db()->prepare("
  SELECT li.id 
  FROM listing_images li 
  JOIN listings l ON l.id = li.listing_id
  WHERE li.id=? AND li.listing_id=? AND l.user_id=?");
$st->execute([$id, $listing_id, $u['id']]);
if(!$st->fetch()) redirect('my-listings.php');

// Seteo portada
db()->prepare("UPDATE listing_images SET is_cover=0 WHERE listing_id=?")->execute([$listing_id]);
db()->prepare("UPDATE listing_images SET is_cover=1 WHERE id=?")->execute([$id]);

redirect('my-listing-images.php?listing_id='.$listing_id);
