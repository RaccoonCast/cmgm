<?php
require_once __DIR__ . '/../utils/DB.php';
require_once __DIR__ . '/../utils/FAARequest.php';

ini_set('display_errors', '0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Allow: POST');
  http_response_code(405);
  exit;
}
$asn = $_POST['asn'] ?? '';
if (!is_string($asn) || !preg_match('/^\d{4}-[A-Z0-9]{3}-\d{1,9}-OE$/D', $asn)) {
  http_response_code(400);
  exit;
}

try {
  if (PHP_SAPI === 'cli-server') $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'];
  require __DIR__ . '/../../includes/functions/sqlpw.php';
  $conn->set_charset('utf8mb4');
  // Claim only existing, uncached rows using the same retry window as the CLI worker.
  $claim = $conn->prepare("UPDATE faa_testing
    SET last_fetch_attempt=NOW(), fetch_attempts=fetch_attempts+1
    WHERE asn=? AND data IS NULL
    AND (last_fetch_attempt IS NULL OR last_fetch_attempt < NOW() - INTERVAL 1 DAY)");
  $claim->execute([$asn]);
  if ($claim->affected_rows) {
    $json = makeRequest(...explode('-', $asn));
    if (!$json || !addToDb($conn, $asn, $json)) {
      http_response_code(502);
      exit;
    }
  }
  $title = $conn->prepare("SELECT " . FAA_MAP_TITLE . " FROM faa_testing WHERE asn=? AND data IS NOT NULL");
  $title->execute([$asn]);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['name' => $title->get_result()->fetch_row()[0] ?? null]);
} catch (Throwable $e) {
  error_log('FAA preload: ' . $e->getMessage());
  http_response_code(500);
}
