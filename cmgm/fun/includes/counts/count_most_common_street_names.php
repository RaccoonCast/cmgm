
<?php

$sql = "SELECT address FROM db WHERE $db_vars AND address <> '';";
$result = $conn->query($sql);

$streetCounts = [];

$streetTypeDisplay = [
    'Street' => 'St',
    'Avenue' => 'Ave',
    'Boulevard' => 'Blvd',
    'Road' => 'Rd',
    'Drive' => 'Dr',
    'Lane' => 'Ln',
    'Court' => 'Ct',
    'Place' => 'Pl',
    'Parkway' => 'Pkwy',
    'Highway' => 'Hwy',
    'Mountainway' => 'Mwy',
    'Terrace' => 'Ter',
    'Circle' => 'Cir',
    'Way' => 'Way'
];

while ($row = $result->fetch_assoc()) {

    // Split multiple addresses in the same record
    $addresses = preg_split('/(?<!\d)\s*\/\s*|\s*\/\s*(?!\d)/', trim($row['address']));

    // Track unique streets for this database record
    $recordStreets = [];

    foreach ($addresses as $address) {

        $address = trim(preg_replace('/\s+/', ' ', $address));

        if ($address === '') continue;

        // Remove house number or house-number range
        $address = preg_replace('/^\d+(?:-\d+)?[A-Za-z]?\s*/', '', $address);

        // Remove directional prefix
        $address = preg_replace('/^(N|S|E|W|NE|NW|SE|SW)\s+/i', '', $address);

        $type = '';

        // Extract street type
        foreach ($streetTypeDisplay as $fullname => $abbreviation) {

            if (preg_match('/\s+(?:' . preg_quote($fullname, '/') . '|' . preg_quote($abbreviation, '/') . ')$/i', $address)) {

                $type = $fullname;

                $address = preg_replace(
                    '/\s+(?:' . preg_quote($fullname, '/') . '|' . preg_quote($abbreviation, '/') . ')$/i',
                    '',
                    $address
                );

                break;
            }
        }

        $street = ucwords(trim($address));

        if ($street === '') continue;

        $key = $street . ($type ? '|' . $type : '');

        if (!isset($streetCounts[$key])) {
            $streetCounts[$key] = [
                'street' => $street,
                'type' => $type,
                'count' => 0
            ];
        }

        // Deduplicate streets within this record
        $recordStreets[$key] = true;
    }

    // Each unique street receives only one count per database record
    foreach ($recordStreets as $key => $_) {
        $streetCounts[$key]['count']++;
    }
}

// Sort by frequency
uasort($streetCounts, fn($a, $b) => $b['count'] <=> $a['count']);

// Apply limit
$streetCounts = array_slice($streetCounts, 0, $limit, true);

if (!isset($json_flag)) echo "<h3>Most Common Streets</h3>";

foreach ($streetCounts as $location => $data) {

    $street = $data['street'];
    $type = $data['type'];
    $count = $data['count'];

    $display = trim($street . ' ' . ($streetTypeDisplay[$type] ?? $type));

    if (isset($chartSeries)) {
        $chartSeries['Streets'][$display] = $count;
        $chartFilters['Streets'][$display] = [
            "street" => $street,
            "street_type" => $type
        ];
    }

    $location_for_url = $current_url
        . "&address=" . urlencode($display);

    $url = '<a href="' . $location_for_url . '">' .
        '<strong>' . htmlspecialchars($display) . '</strong></a>';

    $plural_namething = ($count > 1) ? " records" : " record";

    if (isset($_GET['percents_view'])) {
        echo getPercent($count) . " in " . $url . "<br>";

    } elseif (isset($json_flag)) {
        $json_array[$display] = $count;

    } else {
        echo $count . $plural_namething . " in " . $url . "<br>";
    }
}

echo (isset($_GET['json_flag'])) ? "<br>" : "";

?>
