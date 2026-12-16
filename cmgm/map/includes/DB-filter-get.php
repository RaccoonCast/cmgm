<?php
if (isset($_POST['latitude'])) include __DIR__ . "/DB-filter-post.php";
require_once __DIR__ . '/../../database/includes/wrapped-like-filter.php';
foreach($_GET as $key => $value){
  $likeCondition = wrappedLikeCondition($conn, $key, $value);
  if ($likeCondition !== null) {
    $db_vars = $likeCondition . ($db_vars ?? '');
    continue;
  }

  // Filter for basic sql injection
  $key = mysqli_real_escape_string($conn, $key);
  $value = mysqli_real_escape_string($conn, $value);

  @$fs = @$id = str_replace(' ', '', $value);
  @$trimChar = substr($value, 1);

  if (!empty($value) OR $value == "NULL" OR $value == "0") {
    if ($key != "latitude" && $key != "longitude" && $key != "zoom") @$url_suffix = @$url_suffix . "&" . $key . "=" . $value;
    if ($value == "NULL") $value = null;
    if ($value == "!NULL") $trimChar = null;
    $key = strtolower($key);
    include __DIR__ . "/DB-filter.php";
  }
}
if (!empty($db_vars)) $db_vars = substr(strstr($db_vars," "), 1);
@$db_vars = str_replace('WHERE AND', 'WHERE', @$db_vars);
 ?>

