<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("bookings.php");

$st = db()->prepare("DELETE FROM bookings WHERE id = ?");
$st->execute([$id]);

redirect("bookings.php");
