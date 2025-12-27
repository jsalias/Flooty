<?php
function create_booking(int $listing_id, string $start, string $end): array {
  $l = get_listing($listing_id);
  if (!$l) return ['ok'=>false,'error'=>'Anuncio no encontrado'];
  $d1 = new DateTime($start); $d2 = new DateTime($end);
  if ($d2 <= $d1) return ['ok'=>false,'error'=>'Rango de fechas inválido'];
  $days = (int)$d1->diff($d2)->format('%a');
  $total = $days * (float)$l['price_per_day'];

  // Validar solapamientos básicos
  $st = db()->prepare('SELECT COUNT(*) c FROM bookings WHERE listing_id=? AND status IN ("pending","paid","delivered") AND (start_date < ? AND end_date > ?)');
  $st->execute([$listing_id,$end,$start]);
  $count = (int)$st->fetch()['c'];
  if ($count > 0) return ['ok'=>false,'error'=>'Fechas no disponibles'];

  $ins = db()->prepare('INSERT INTO bookings(listing_id,renter_id,start_date,end_date,days,total_amount) VALUES (?,?,?,?,?,?)');
  $ins->execute([$listing_id,current_user()['id'],$start,$end,$days,$total]);
  return ['ok'=>true,'id'=>db()->lastInsertId(),'total'=>$total,'days'=>$days];
}

function my_bookings(int $uid): array {
  $st = db()->prepare('SELECT b.*, l.title FROM bookings b JOIN listings l ON l.id=b.listing_id WHERE b.renter_id=? ORDER BY b.id DESC');
  $st->execute([$uid]);
  return $st->fetchAll();
}

function admin_bookings(): array {
  $st = db()->query('SELECT b.id, l.title, u.name AS renter, b.start_date, b.end_date, b.total_amount, b.status FROM bookings b JOIN listings l ON l.id=b.listing_id JOIN users u ON u.id=b.renter_id ORDER BY b.id DESC LIMIT 200');
  return $st->fetchAll();
}

function update_booking_status(int $id, string $status): void {
  $allowed = ['pending','paid','delivered','returned','cancelled'];
  if (!in_array($status,$allowed)) return;
  $st = db()->prepare('UPDATE bookings SET status=? WHERE id=?');
  $st->execute([$status,$id]);
}
