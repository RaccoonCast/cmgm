<?php
//  cody and alps' purple iphones (CAAPI)
header('Pragma: no-cache');
define('CMGM_PERSISTENT_SQL', true);
include '../../functions.php'; 

$dateOfData = mysqli_fetch_assoc(mysqli_query($conn, "SELECT last_run FROM poly_enbs_date"))['last_run'];

$lastUpdateTime = new DateTime($dateOfData, new DateTimeZone('UTC'));
$currentTime = new DateTime("now", new DateTimeZone('UTC'));

$diffSeconds = $currentTime->getTimestamp() - $lastUpdateTime->getTimestamp();

if ($diffSeconds < 120) { // if data is less than 2 minutes recent, refuse.
    die("Data is up to date. (reasonably)");
}
mysqli_query($conn, "CALL update_poly_enbs(NULL, NULL, NULL, NULL);");

echo "Table updated.";
?>