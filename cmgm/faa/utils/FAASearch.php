<?php
require_once __DIR__ . '/DB.php';
// The shared DB configuration matches local hosts without a development port.
if (PHP_SAPI === 'cli-server') {
  $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'];
}

function searchDate(string $value): DateTimeImmutable
{
  $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
  if (!$date || $date->format('Y-m-d') !== $value) {
    throw new InvalidArgumentException('Enter a valid date.');
  }
  return $date;
}

function searchCases(array $query): array
{
  $lat = filter_var($query['lat'] ?? null, FILTER_VALIDATE_FLOAT);
  $lon = filter_var($query['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  $miles = filter_var($query['radius'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($lat === false || $lon === false || abs($lat) > 90 || abs($lon) > 180) {
    throw new InvalidArgumentException('Enter latitude and longitude in decimal degrees.');
  }
  if ($miles === false || $miles < 0.1 || $miles > 50) {
    throw new InvalidArgumentException('Choose a radius between 0.1 and 50 miles.');
  }

  $today = new DateTimeImmutable('today');
  $from = searchDate($query['from'] ?? '');
  $to = searchDate($query['to'] ?? '');
  if ($from > $to || $to > $today) {
    throw new InvalidArgumentException('Choose an ordered date range ending today or earlier.');
  }
  require __DIR__ . '/../../includes/functions/sqlpw.php';
  $conn->set_charset('utf8mb4');
  $meters = $miles * 1609.344;
  $angle = $meters / 6370986;
  $dy = rad2deg($angle);
  // A circle touching a pole can cover every longitude.
  $dx = abs($lat) + $dy >= 90 ? 180 : rad2deg(asin(sin($angle) / cos(deg2rad($lat))));
  $west = $lon - $dx;
  $east = $lon + $dx;
  $longitude = 'longitude BETWEEN ? AND ?';
  if ($west < -180 || $east > 180) {
    $longitude = '(longitude >= ? OR longitude <= ?)';
    if ($west < -180) $west += 360;
    if ($east > 180) $east -= 360;
  }
  $stmt = $conn->prepare("SELECT asn, data IS NOT NULL AS cached, latitude AS lat, longitude AS lon,
    " . FAA_MAP_TITLE . " AS name, structure_type AS structure, height_agl AS height, status,
    COALESCE(received_date, submitted_date) AS date, received_date IS NULL AS submitted
    FROM faa_testing WHERE latitude BETWEEN ? AND ? AND $longitude
    AND asn LIKE '%-OE' AND COALESCE(received_date, submitted_date) BETWEEN ? AND ?
    AND ST_Distance_Sphere(POINT(IF(longitude=-180,180,longitude),latitude),POINT(?,?)) <= ?
    ORDER BY date DESC, asn LIMIT 1001");
  $stmt->execute([$lat-$dy, $lat+$dy, $west, $east, $query['from'], $query['to'], $lon == -180 ? 180 : $lon, $lat, $meters]);
  return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
