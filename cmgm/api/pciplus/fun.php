<?php
//  cody and alps' purple iphones (CAAPI)
$statParams = $_GET;
$statParams['limit'] = filter_var($_GET['limit'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]) ?: 15;

function funHref($path, array $params = []) {
  $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
  return htmlspecialchars($path . ($query === '' ? '' : '?' . $query), ENT_QUOTES, 'UTF-8');
}

$current_url = funHref('/fun/', $_GET);

include "includes/functions.php"; // error msg / report function
include "../../database/includes/DB-filter-get.php";
$limit = isset($_GET['limit']) ? $_GET['limit'] : 100000;
$json_flag = "true";
$db_vars = "1=1 " . $db_vars;

include "../../fun/includes/counts/" . $_GET['q'];
if (isset($_GET['showTotals'])) include "../../fun/includes/counts/count_records_created_by_everyone.php";
echo json_encode($json_array);
?>