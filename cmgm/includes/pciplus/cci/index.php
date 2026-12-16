<?php
header("Access-Control-Allow-Origin: *");
header('Content-type: application/json');
$var = file_get_contents("small_cells.geojson");
echo $var;
?>