<?php
// Placeholder de integración (Stripe/PayPal/Redsys)
function simulate_payment(int $booking_id): bool {
  update_booking_status($booking_id,'paid');
  return true;
}
