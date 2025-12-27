<?php
require_once __DIR__.'/../api/bootstrap.php';
require_login();

$u  = current_user();
$id = (int)($_GET['id'] ?? 0);
if(!$id){ redirect('my-listings.php'); }

// Asegurar ownership
$chk = db()->prepare("SELECT id FROM listings WHERE id=? AND user_id=?");
$chk->execute([$id, (int)$u['id']]);
if(!$chk->fetch()){ redirect('my-listings.php'); }

// Borrar (si preferís soft-delete, cambiá a UPDATE status='deleted')
$del = db()->prepare("DELETE FROM listings WHERE id=? AND user_id=?");
$del->execute([$id, (int)$u['id']]);

redirect('my-listings.php');
