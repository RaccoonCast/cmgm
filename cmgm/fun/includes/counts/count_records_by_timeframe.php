<?php
// Define date ranges
$today = date("Y-m-d");
$yesterday = date("Y-m-d", strtotime("-1 day"));
$within_last_7_days = date("Y-m-d", strtotime("-1 week"));
$within_last_30_days = date("Y-m-d", strtotime("-1 month"));
$within_last_90_days = date("Y-m-d", strtotime("-3 months"));
$within_last_180_days = date("Y-m-d", strtotime("-6 months"));
$within_last_365_days = date("Y-m-d", strtotime("-12 months"));
$all_time = "2000-01-01";

// Define SQL query
$sql = "SELECT
    SUM(CASE WHEN date_added LIKE '$today%' THEN 1 ELSE 0 END) AS record_count_today,
    SUM(CASE WHEN date_added LIKE '$yesterday%' THEN 1 ELSE 0 END) AS record_count_yesterday,
    SUM(CASE WHEN date_added >= '$within_last_7_days' THEN 1 ELSE 0 END) AS record_count_within_last_7_days,
    SUM(CASE WHEN date_added >= '$within_last_30_days' THEN 1 ELSE 0 END) AS record_count_within_last_30_days,
    SUM(CASE WHEN date_added >= '$within_last_90_days' THEN 1 ELSE 0 END) AS record_count_within_last_90_days,
    SUM(CASE WHEN date_added >= '$within_last_180_days' THEN 1 ELSE 0 END) AS record_count_within_last_180_days,
    SUM(CASE WHEN date_added >= '$within_last_365_days' THEN 1 ELSE 0 END) AS record_count_within_last_365_days,
    SUM(CASE WHEN date_added >= '$all_time' THEN 1 ELSE 0 END) AS record_count_all_time
    FROM db WHERE $db_vars";

// Execute the query
$result = $conn->query($sql);

if (!isset($json_flag)) echo "<h3>Pins created by timelines</h3>";

// Access the counts if the query was successful
if ($result) {
    $row = $result->fetch_assoc();

    // Display results
    $periods = [ 'today', 'yesterday', 'within_last_7_days', 'within_last_30_days', 'within_last_90_days', 'within_last_180_days', 'within_last_365_days', 'all_time' ];
    if (isset($chartSeries)) {
        $previous = 0;
        $labels = ['Today', 'Yesterday', 'Rest of last week', 'Rest of last month', '1–3 months',
            '3–6 months', '6–12 months', 'Older'];
        foreach ($periods as $index => $period) {
            $count = (int) $row["record_count_$period"];
            $chartSeries['Creation timelines'][$labels[$index]] = $index < 2 ? $count : $count - $previous;
            $previous = $index < 2 ? $previous + $count : $count;
        }
    }

    foreach ($periods as $index => $period) {
        $date_window = ($period == "today" || $period == "yesterday") ? $$period : ">" . $$period;
        if (isset($chartSeries)) $chartFilters['Creation timelines'][$labels[$index]] = ['date' => $date_window];
        $count = $row["record_count_$period"];

        if (isset($_GET['percents_view'])) {
            $count_as_percent = getPercent($count);
            $link = "<a href='{$current_url}&date=$date_window'>$count_as_percent</a>";
        } elseif (isset($json_flag)) {
            $json_array[$date_window] = $count;
        } else {
            $link = "<a href='{$current_url}&date=$date_window'>$count</a>";
        }
        echo (!isset($json_flag)) ? "Created " . str_replace('_', ' ', $period) . ": " . ($count > 0 ? $link : "0") . "<br>" : "";
    }

    // Free the result set
    $result->free_result();
}

echo (isset($_GET['json_flag'])) ? "<br>" : "";
?>
