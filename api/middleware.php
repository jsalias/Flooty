<?php
function only_post_with_csrf(): void {
  if (!is_post() || !csrf_check($_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Solicitud inválida');
  }
}
