<?php
require_once __DIR__ . '/../../api/bootstrap.php';
require_admin();

$id = $_GET['id'] ?? null;
if (!$id) redirect("bookings.php");

$stmt = db()->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$id]);
$b = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$b) redirect("bookings.php");

$users    = db()->query("SELECT id,name FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$listings = db()->query("SELECT id,title FROM listings ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $renter_id = intval($_POST['renter_id'] ?? 0);
  $listing_id = intval($_POST['listing_id'] ?? 0);
  $start      = $_POST['start_date'] ?? null;
  $end        = $_POST['end_date'] ?? null;
  $status     = $_POST['status'] ?? $b['status'];

  if (!$renter_id || !$listing_id || !$start || !$end) {
    $msg = "⚠️ Complete campos obligatorios";
  } else {

    // Recalc days + total
    $st = db()->prepare("SELECT price_per_day FROM listings WHERE id=?");
    $st->execute([$listing_id]);
    $row = $st->fetch();
    $daily = floatval($row['price_per_day']);

    $d1 = new DateTime($start);
    $d2 = new DateTime($end);
    $days = max(1, $d1->diff($d2)->days);
    $total = $days * $daily;

    $st = db()->prepare("
      UPDATE bookings
      SET listing_id=?, renter_id=?, start_date=?, end_date=?, days=?, total_amount=?, status=?
      WHERE id=?
    ");
    $st->execute([$listing_id,$renter_id,$start,$end,$days,$total,$status,$id]);

    redirect("bookings.php");
  }
}
?>
