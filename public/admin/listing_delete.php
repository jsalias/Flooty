<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("listings.php");

$st = db()->prepare("DELETE FROM listings WHERE id = ?");
$st->execute([$id]);

redirect("listings.php");
