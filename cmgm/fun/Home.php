<?php 
$allowGuests = true;
include '../functions.php'; ?>
<!DOCTYPE HTML>
<html>
    <head>
    <link rel="canonical" href="https://cmgm.us/fun">
    <?php
    $statParams = $_GET;
    $statParams['limit'] = filter_var($_GET['limit'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]) ?: 15;

    // Include common functions
    $titleOverride = 'true';
    include '../includes/functions/headhtml.php';
    echo '<script src="includes/functions/hideme.js"></script>';

    // Include DB filter
    include '../database/includes/DB-filter-get.php';

    // Set default filter
    $db_vars = isset($db_vars) ? '1=1 ' . $db_vars : '1=1 ';

    
    // Function to create a statistics box
    include 'includes/functions/statbox.php';
    
    include 'includes/functions/getPercent.php'; //
    include 'includes/counts/count_records_total.php';
    
    echo '</head><body><div id="content_body">';

    // Display filters if 'showsql' is set
    // (Run within <body>, or it starts <body> early)
    if (isset($_GET['showsql'])) {
        echo 'Filters: ' . $db_vars . '<br><hr><br>';
    }

    if (!isset($_GET['q'])) {
        include 'includes/counts/count_all.php';
    } else {
        echo '<div class="statistics-wrapper statistics-detail">';
        statBox(preg_replace('/[^a-zA-Z._]/', '', $_GET['q']), $db_vars, $conn, $statParams);
        echo '</div>';
    }

    include 'includes/footer.php';
    echo '</div></body></html>';
    // Close the database connection
    $conn->close();

?>
