<?php
ini_set('memory_limit','2048M');
//  cody and alps' purple iphones (CAAPI)
header("Access-Control-Allow-Origin: *");
header('Content-type: application/json');

header('Cache-Control: no-store');
header('Pragma: no-cache');
define('CMGM_PERSISTENT_SQL', true);
include '../../includes/functions/sqlpw.php'; 
// Apply the filters.
include "filterPoly.php";

$conn->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, true);

$result = $conn->query($sql_query, MYSQLI_USE_RESULT);

$buf = '[';
$count = 0;
$first = true;

while ($row = $result->fetch_assoc()) {
    $buf .= ($first ? '' : ',') . json_encode($row);
    $first = false;
    if (++$count >= 500) {
        echo $buf;
        $buf = '';
        $count = 0;
    }
}

echo $buf . ']';

$result->close();
$conn->close();
?>