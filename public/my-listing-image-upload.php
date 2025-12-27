<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  redirect('my-listings.php');
}

/* ✅ CSRF */
if (!csrf_check($_POST['csrf'] ?? '')) {
  $listing_id = (int)($_POST['listing_id'] ?? 0);
  redirect('my-listing-images.php?listing_id='.$listing_id.'&err='.urlencode('CSRF inválido'));
}

$config = require __DIR__.'/../config/config.php';
$uploadsDir = rtrim($config['app']['uploads_dir'], '/\\');
$uploadsUrl = $config['app']['uploads_url'];

$listing_id = intval($_POST['listing_id'] ?? 0);
if(!$listing_id) redirect('my-listings.php');

// Verificar propiedad
$st = db()->prepare("SELECT id FROM listings WHERE id=? AND user_id=?");
$st->execute([$listing_id, $u['id']]);
if(!$st->fetch()) redirect('my-listings.php');

// Validaciones
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$max = 5*1024*1024; // 5MB

if (empty($_FILES['images']) || empty($_FILES['images']['tmp_name'])) {
  redirect('my-listing-images.php?listing_id='.$listing_id.'&err='.urlencode('No se recibió ningún archivo'));
}

if(!is_dir($uploadsDir)) {
  if(!mkdir($uploadsDir, 0775, true) && !is_dir($uploadsDir)) {
    redirect('my-listing-images.php?listing_id='.$listing_id.'&err='.urlencode('No se pudo crear la carpeta de uploads'));
  }
}

$ins = db()->prepare("INSERT INTO listing_images (listing_id, path, is_cover) VALUES (?,?,0)");

$uploaded = 0;
$skipped  = 0;

foreach($_FILES['images']['tmp_name'] as $i => $tmp){
  if(empty($tmp) || !is_uploaded_file($tmp)) { $skipped++; continue; }

  $size = (int)($_FILES['images']['size'][$i] ?? 0);
  if ($size <= 0 || $size > $max) { $skipped++; continue; }

  $type = @mime_content_type($tmp);
  if (!isset($allowed[$type])) { $skipped++; continue; }

  $ext  = $allowed[$type];
  $name = 'l'.$listing_id.'_'.bin2hex(random_bytes(8)).'.'.$ext;
  $dest = $uploadsDir.DIRECTORY_SEPARATOR.$name;

  if (move_uploaded_file($tmp, $dest)) {
    $ins->execute([$listing_id, $name]);
    $uploaded++;
  } else {
    $skipped++;
  }
}

/* ✅ Si no hay portada, marcamos la primera (seguro, sin UPDATE con ORDER/LIMIT) */
$coverCheck = db()->prepare("SELECT id FROM listing_images WHERE listing_id=? AND is_cover=1 LIMIT 1");
$coverCheck->execute([$listing_id]);
$hasCover = $coverCheck->fetchColumn();

if (!$hasCover) {
  $first = db()->prepare("SELECT id FROM listing_images WHERE listing_id=? ORDER BY id ASC LIMIT 1");
  $first->execute([$listing_id]);
  $firstId = (int)$first->fetchColumn();

  if ($firstId > 0) {
    db()->prepare("UPDATE listing_images SET is_cover=1 WHERE id=? AND listing_id=?")->execute([$firstId, $listing_id]);
  }
}

if ($uploaded > 0) {
  redirect('my-listing-images.php?listing_id='.$listing_id.'&msg='.urlencode("Subidas: $uploaded. Omitidas: $skipped."));
} else {
  redirect('my-listing-images.php?listing_id='.$listing_id.'&err='.urlencode("No se pudo subir ninguna imagen. Omitidas: $skipped (revisá formato/tamaño)."));
}
