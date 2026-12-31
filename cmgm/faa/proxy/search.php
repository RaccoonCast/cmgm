<?php
require_once __DIR__ . '/../utils/FAASearch.php';
date_default_timezone_set('America/Los_Angeles');
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ob_start();
try {
  if (array_filter($_GET, 'is_array')) {
    throw new InvalidArgumentException('Invalid search parameters.');
  }
  $cases = searchCases($_GET);
  $result = ['cases' => array_slice($cases, 0, 1000), 'limited' => count($cases) > 1000];
} catch (InvalidArgumentException $e) {
  http_response_code(400);
  $result = ['error' => $e->getMessage()];
} catch (Throwable $e) {
  error_log('FAA map: ' . $e->getMessage());
  http_response_code(502);
  $result = ['error' => 'Could not retrieve FAA data. Try again or narrow your search.'];
}
ob_end_clean();
echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
