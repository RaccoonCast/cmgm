<?php
die();
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/plain');

define('CMGM_PERSISTENT_SQL', false);
include __DIR__ . '/../../includes/functions/sqlpw.php'; // verify this path

if (!is_writable(__DIR__)) {
    exit("Directory is NOT writable by PHP user: " . __DIR__ . "\n");
}

$sql = "
    SELECT FLOOR(poly_latitude) AS lat_bin,
           FLOOR(poly_longitude) AS lon_bin,
           COUNT(*) AS cnt
    FROM poly_enbs
    WHERE poly_latitude <> 0.0 AND poly_longitude <> 0.0
    GROUP BY lat_bin, lon_bin
";

$result = $conn->query($sql);
if (!$result) {
    exit("Query failed: " . $conn->error . "\n");
}

$grid = [];
while ($row = $result->fetch_assoc()) {
    $grid[$row['lat_bin'] . ',' . $row['lon_bin']] = (int) $row['cnt'];
}

$result->close();
$conn->close();

$outFile = __DIR__ . '/density_grid.php';
$tmpFile = $outFile . '.tmp';
$php = "<?php\n// Auto-generated " . gmdate('Y-m-d H:i:s') . " UTC\nreturn " . var_export($grid, true) . ";\n";

$bytes = file_put_contents($tmpFile, $php, LOCK_EX);
if ($bytes === false) {
    exit("file_put_contents failed for $tmpFile\n");
}

if (!rename($tmpFile, $outFile)) {
    exit("rename failed from $tmpFile to $outFile\n");
}

echo "Success! Wrote " . count($grid) . " bins ($bytes bytes) to $outFile\n";