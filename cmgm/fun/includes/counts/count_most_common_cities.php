<?php
$sql = "SELECT city, state, COUNT(city) AS city_count FROM db WHERE $db_vars AND city <> '' GROUP BY city, state ORDER BY city_count DESC LIMIT $limit;";
$result = $conn->query($sql);

if (!isset($json_flag)) echo "<h3>Most common cities</h3>";

while ($row = $result->fetch_assoc()) {
  $location = $row["city"] . ', ' . $row['state'];
  if (isset($chartSeries)) $chartSeries['Cities'][$location] = $row["city_count"];
  if (isset($chartSeries)) $chartFilters['Cities'][$location] = ["city" => $row["city"], "state" => $row["state"]];
  $location_for_url = $current_url . "&city=" . $row["city"] . "&state=" . $row['state'];

  $url = '<a href="'. $location_for_url.'">'.$location.'</a>';
  $plural_namething = ($row["city_count"] > 1) ? " records" : " record";

  if (isset($_GET['percents_view']))  { echo getPercent($row["city_count"]) . "  in " . $url . "<br>";
  } elseif (isset($json_flag))        { $json_array[$location] = $row["city_count"];
  } else                              { echo $row["city_count"] . $plural_namething . "  in " . $url . "<br>";
  }

}

echo (isset($_GET['json_flag'])) ? "<br>" : "";
?>
