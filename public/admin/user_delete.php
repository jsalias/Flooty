<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("users.php");

// Evitar que borres tu propio admin
if ($id == current_user()['id']) {
  echo "❌ No podés borrar tu propio usuario admin.";
  exit;
}

$st = db()->prepare("DELETE FROM users WHERE id = ?");
$st->execute([$id]);

redirect("users.php");
