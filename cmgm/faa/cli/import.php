<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../utils/DB.php';
require_once __DIR__ . '/../utils/FAARequest.php';

function download(string $path)
{
  $file = tmpfile();
  $curl = curl_init('https://oeaaa.faa.gov/oeaaa/' . $path);
  curl_setopt_array($curl, [
    CURLOPT_FILE => $file, CURLOPT_ENCODING => '', CURLOPT_FAILONERROR => true,
    CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 300
  ]);
  if (!curl_exec($curl) || curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200) {
    throw new RuntimeException("Download failed: $path " . curl_error($curl));
  }
  rewind($file);
  $gzip = fread($file, 2) === "\x1f\x8b";
  rewind($file);
  if ($gzip) stream_filter_append($file, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 31]);
  return $file;
}

function importArchive(mysqli $conn, string $region, int $year): void
{
  $name = "Part77$region${year}List.gzip";
  $file = download("oe3a-external-api/downloadArchives.do?fname=$name");
  $headers = array_map('trim', fgetcsv($file, 0, ',', '"', '\\'));
  $fields = [
    'latitude'=>'LATITUDE', 'longitude'=>'LONGITUDE', 'representative_name'=>'REPRESENTATIVE NAME',
    'sponsor_name'=>'SPONSOR NAME', 'received_date'=>'RECEIVED DATE', 'structure_type'=>'STRUCTURE TYPE',
    'height_agl'=>'AGL HEIGHT DET', 'status'=>'STATUS'
  ];
  if (array_diff([...array_values($fields), 'STUDY (ASN)', 'FREQUENCY_JSON'], $headers)) {
    throw new RuntimeException("Unexpected headers in $name");
  }
  $columns = implode(',', array_keys($fields));
  $updates = [];
  foreach ($fields as $column => $header) {
    $updates[] = "$column=COALESCE(incoming.$column,faa_testing.$column)";
  }
  $insert = "INSERT INTO faa_testing (asn,csv_data,archive_updated,$columns)
    VALUES ";
  $update = " AS incoming ON DUPLICATE KEY UPDATE
    archive_updated=NOW(),last_seen=NOW(),
    csv_data=JSON_MERGE_PATCH(COALESCE(faa_testing.csv_data,JSON_OBJECT()),incoming.csv_data),"
    . implode(',', $updates);
  $batch = [];
  $flush = function () use ($conn, &$batch, $insert, $update) {
    if (!$batch) return;
    $slots = implode(',', array_fill(0, count($batch), '(?,?,NOW(),?,?,?,?,?,?,?,?)'));
    $conn->prepare($insert . $slots . $update)->execute(array_merge(...$batch));
    $batch = [];
  };
  $count = 0;
  $conn->begin_transaction();
  try {
    while (($values = fgetcsv($file, 0, ',', '"', '\\')) !== false) {
      if (count($values) === 1 && (trim($values[0] ?? '') === '' || str_starts_with($values[0], 'Data as of'))) continue;
      if (count($values) !== count($headers)) throw new RuntimeException("Malformed row after $count in $name");
      $row = array_combine($headers, $values);
      $asn = trim($row['STUDY (ASN)']);
      if (!preg_match('/^\d{4}-[A-Z0-9]{3}-\d+-(OE|NRA)$/D', $asn)) throw new RuntimeException("Unexpected ASN $asn");
      // FAA backslash-escapes the double quotes in the final CSV column.
      $freq = $row['FREQUENCY_JSON'];
      if ($freq !== '' && json_decode($freq) === null) {
        $decoded = str_replace('\\"', '"', $freq);
        if (json_decode($decoded) !== null) $row['FREQUENCY_JSON'] = $decoded;
      }
      $metadata = [];
      foreach ($fields as $column => $header) {
        $value = trim($row[$header]);
        if ($column === 'height_agl' && $value === '') $value = trim($row['AGL HEIGHT PROPOSED'] ?? '');
        $metadata[] = $value === '' ? null : $value;
      }
      $record = array_filter($row, fn($v) => trim($v) !== '');
      $batch[] = [$asn, json_encode($record, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), ...$metadata];
      if (++$count % 250 === 0) {
        $flush();
        $conn->commit();
        $conn->begin_transaction();
      }
    }
    $flush();
    if (!$count) throw new RuntimeException("Empty archive $name");
    $conn->commit();
    echo "$name: $count rows\n";
  } catch (Throwable $e) {
    $conn->rollback();
    throw $e;
  }
}

function fetchMissing(mysqli $conn, int $limit, ?string $region, ?int $year): void
{
  $find = $conn->prepare("SELECT asn FROM faa_testing WHERE last_updated IS NULL AND data IS NULL
    AND (last_fetch_attempt IS NULL OR last_fetch_attempt < NOW() - INTERVAL 1 DAY)
    AND asn LIKE ? ORDER BY last_fetch_attempt, received_date DESC, pk LIMIT 100");
  $mark = $conn->prepare("UPDATE faa_testing SET last_fetch_attempt=NOW(), fetch_attempts=fetch_attempts+1
    WHERE asn=? AND data IS NULL AND (last_fetch_attempt IS NULL OR last_fetch_attempt < NOW() - INTERVAL 1 DAY)");
  $failed = 0;
  $attempts = 0;
  while ($attempts < $limit) {
    $find->execute([($year ?? '%') . '-' . ($region ?? '%') . '-%-OE']);
    $batch = $find->get_result();
    if (!$batch->num_rows) break;
    while ($attempts < $limit && ($row = $batch->fetch_assoc())) {
      $asn = $row['asn'];
      $mark->execute([$asn]);
      if (!$mark->affected_rows) continue;
      if ($attempts++) sleep(1);
      $json = makeRequest(...explode('-', $asn));
      if (!$json || !addToDb($conn, $asn, $json)) {
        fwrite(STDERR, "No valid detail for $asn; retained CSV.\n");
        if (++$failed >= 5) throw new RuntimeException('Five consecutive failures; pausing API requests.');
      } else {
        $failed = 0;
        echo "Cached $asn\n";
      }
    }
  }
  echo "Attempted $attempts detail requests.\n";
}

$options = getopt('', ['all','region:','year:','fetch:','help']);
$region = isset($options['region']) ? strtoupper($options['region']) : null;
$year = isset($options['year']) ? (int) $options['year'] : null;
$limit = $options['fetch'] ?? '25';
if (!$options || isset($options['help']) || !ctype_digit($limit) ||
    ($region !== null && !preg_match('/^[A-Z]{3}$/D', $region)) ||
    ($year !== null && (string)$year !== $options['year'])) {
  exit("php import.php --region=AWP --year=2025 [--fetch=25] | --all [--fetch=0] | --fetch=100\n");
}
$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../..');
$_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = 'localhost';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require $_SERVER['DOCUMENT_ROOT'] . '/includes/functions/sqlpw.php';
$conn->set_charset('utf8mb4');
$import = isset($options['all']) || $region !== null || $year !== null;
if ($import) {
  $inventory = download('oe3a/external/portal-api/getReportYearsPerRegion.do');
  $regions = json_decode(stream_get_contents($inventory), true, 512, JSON_THROW_ON_ERROR)['part77'];
  $matched = false;
  $failures = [];
  foreach ($regions as $code => $years) {
    if ($region !== null && $region !== $code) continue;
    foreach ($years as $y) {
      if ($year !== null && $year !== (int)$y) continue;
      try {
        importArchive($conn, $code, $y);
      } catch (mysqli_sql_exception $e) {
        throw $e;
      } catch (RuntimeException $e) {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        $failures[] = "$code-$y";
      }
      $matched = true;
    }
  }
  if (!$matched) throw new RuntimeException('No matching FAA archives.');
}
if ($import || isset($options['fetch'])) fetchMissing($conn, (int)$limit, $region, $year);

if (!empty($failures)) {
  fwrite(STDERR, "Incomplete archives: " . implode(', ', $failures) . PHP_EOL);
  exit(1);
}
