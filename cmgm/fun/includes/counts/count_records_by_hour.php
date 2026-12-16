<?php
$sql = "SELECT EXTRACT(HOUR FROM date_added) AS hour_of_day, COUNT(*) AS value_occurrence FROM db 
WHERE $db_vars AND NOT (date_added < '2023-08-26 00:00:00' AND TIME(date_added) = '00:00:00')
GROUP BY hour_of_day ORDER BY value_occurrence DESC LIMIT $limit; ";

$result = $conn->query($sql);

if (!isset($json_flag)) echo "<h3>Pin times</h3>";

while ($row = $result->fetch_assoc()) {
  $hour = str_pad($row['hour_of_day'], 2, '0', STR_PAD_LEFT);
  $formatted_hour = date("g A", strtotime("$hour:00:00"));
  if (isset($chartSeries)) $chartSeries['Creation hours'][$formatted_hour] = $row["value_occurrence"];
  if (isset($chartSeries)) $chartFilters['Creation hours'][$formatted_hour] = ["time" => $hour];

  $plural_namething = ($row["value_occurrence"] > 1) ? " records" : " record";

  if (isset($_GET['percents_view'])) {
    echo getPercent($row["value_occurrence"]) . " of " . $plural_namething . ' created during ' . '<a href="' . $current_url . '&time=' . $hour . '">' . $formatted_hour  . '</a><br>';
  } elseif (isset($json_flag)) {
    $json_array[$formatted_hour] = $row["value_occurrence"];
  } else {
    echo $row["value_occurrence"] . $plural_namething . ' created during ' . '<a href="' . $current_url . '&time=' . $hour . '">' . $formatted_hour  . '</a><br>';
  }
}


echo (isset($_GET['json_flag'])) ? "<br>" : "";
?>
