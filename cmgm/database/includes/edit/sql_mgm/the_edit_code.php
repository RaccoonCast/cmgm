<?php
// Edit
$sql_edit = "UPDATE db SET ";

$intFields = [
    ...array_map(fn($i) => "LTE_$i", range(1, 9)),
    ...array_map(fn($i) => "NR_$i", range(1, 6)),
    ...array_map(fn($i) => "PCI_$i", range(1, 30)),
    'region_lte', 'region_nr',
    'permit_score', 'trails_match', 'equipment_matches_carrier',
    'cellmapper_triangulation', 'image_evidence', 'verified_by_visit',
    'sector_split_match', 'only_reasonable_location',
    'archival_antenna_addition', 'carriers_ruled_out', 'alt_carriers_here',
];

if (isset($_POST['edittag'])) {
    $validCarriers = ['T-Mobile', 'ATT', 'Verizon', 'Sprint', 'Dish', 'Unknown'];
    $postCarrier = trim((string)($_POST['carrier'] ?? ''));
    $postLte1 = trim((string)($_POST['LTE_1'] ?? ''));

    if (!in_array($postCarrier, $validCarriers, true)) {
        $thrownError = 'Invalid carrier.';
    } elseif ($postLte1 !== '' && !preg_match('/^\d{1,9}$/', $postLte1)) {
        $thrownError = 'LTE_1 must be empty or 1-9 digits.';
    }

    if (isset($thrownError)) {
        foreach ($_POST as $key => $value) {
            $$key = $value;
        }
    } else {
        $fieldsToReplace = ['evidence_a', 'evidence_b', 'evidence_c', 'extra_a', 'extra_b', 'extra_c', 'extra_d', 'extra_e', 'extra_f', 'photo_a', 'photo_b', 'photo_c', 'photo_d', 'photo_e', 'photo_f'];
        $removeLeadindZeroes = ['sv_a_date', 'sv_b_date', 'sv_c_date', 'sv_d_date', 'sv_e_date', 'sv_f_date'];

        foreach ($_POST as $key => $value) {
            if ($key != "username") {
                $value = strip_tags($value);
            }

            if (in_array($key, $fieldsToReplace) && substr($value, 0, 1) === '$') {
                $value = 'https://siteportal.calepa.ca.gov/nsite/map/results/summary/' . substr($value, 1);
            }elseif (in_array($key, $fieldsToReplace) && preg_match('/^mw\d+\s*$/', $value)) {
                $value = '[https://wireless2.fcc.gov/UlsApp/UlsSearch/licenseLocSum.jsp?licKey=](https://wireless2.fcc.gov/UlsApp/UlsSearch/licenseLocSum.jsp?licKey=)' . substr(trim($value), 2);
            } elseif (in_array($key, $fieldsToReplace) && substr($value, 0, 1) === '$') {
                $value = 'https://web.archive.org/web/' . substr($value, 1);
            } elseif (in_array($key, $fieldsToReplace) && substr($value, 0, 22) === 'https://canon.cmgm.us/') {
                $value = '@' . str_replace("%5C", "/", substr($value, 22));
            } elseif (in_array($key, $fieldsToReplace) && substr($value, 0, 1) === '@' && is_numeric(substr($value, 1, 2))) {
                $value = file_get_contents('https://canon.cmgm.us/getPath.php?q=' . substr($value, 1) . '&doNotRedir');
            } elseif (in_array($key, $fieldsToReplace) && strpos($value, '&antennasearch') === false && preg_match("/(\d{2}|\d{4})-(\w+)-(\d+)-(OE|NRA)/i", $value, $faa_match)) {
                // Replace raw text, or AntennaSearch "nonregTower" link
                $value = "https://cmgm.us/faa?asn={$faa_match[0]}";
            } elseif (in_array($key, $fieldsToReplace) && str_contains($value, 'wireless2.fcc.gov/UlsApp/')) {
                $value = preg_replace('/;JSESSIONID_[^=]+=[^?&#]*/i', '', $value); // Clean up FCC ULS URLs
            }

            if (in_array($key, $removeLeadindZeroes) && substr($value, 0, 1) === '0') {
                $value = substr($value, 1);
            }

            $value = preg_match('/unique_system_identifier=(\d+)/', $value, $matches) ? "https://wireless2.fcc.gov/UlsApp/UlsSearch/licenseLocSum.jsp?licKey={$matches[1]}" : $value;
            $value = preg_match('/https:\/\/maprad\.io\/us\/search\/licence\/.*?\/.*?-(\d+)/', $value, $matches) ? "https://wireless2.fcc.gov/UlsApp/UlsSearch/licenseLocSum.jsp?licKey={$matches[1]}" : $value;

            include "latitude_longitude.php";

            if ($key == "region_lte" || $key == "region_nr") {
                $plmn = match ($_POST['carrier']) {
                    'T-Mobile' => 310260,
                    'ATT'      => 310410,
                    'Verizon'  => 311480,
                    'Sprint'   => 310120,
                    'Dish'     => 313340,
                    default    => null,
                };

                $rat = ($key == "region_lte") ? "LTE" : "NR";
                $enb_var = ($rat == "LTE") ? "lte_enb" : "nr_gnb";
                $max = ($rat == "LTE") ? 9 : 6;

                for ($i = 1; $i <= $max; $i++) {
                    $nb = $_POST["{$rat}_$i"] ?? '';

                    if (!empty($nb) && is_numeric($nb)) {
                        if (!isset($$enb_var) && empty($value)) $$enb_var = $nb;
                        if ($plmn !== null) {
                            $conn->query("INSERT IGNORE INTO poly_enbs_queue (plmn, rat, enb) VALUES ($plmn, '$rat', $nb)");
                        }
                    }
                }

                if ($plmn !== null && ((($rat == "NR") && isset($nr_gnb)) || (($rat == "LTE") && isset($lte_enb)))) {
                    $enb = isset($nr_gnb) ? $nr_gnb : $lte_enb;
                    $sql_lat = $_POST['latitude'];
                    $sql_lon = $_POST['longitude'];
                    $result = $conn->query("SELECT tac FROM local_poly_beta WHERE TAC IS NOT NULL AND latitude IS NOT NULL AND longitude IS NOT NULL AND plmn = $plmn AND rat = '$rat' AND enb = '$enb' LIMIT 1");

                    $row = $result?->fetch_row();

                    if ($row === null) {
                        $boundsSWLat = $sql_lat - 0.75;
                        $boundsSWLon = $sql_lon - 0.75;
                        $boundsNELat = $sql_lat + 0.75;
                        $boundsNELon = $sql_lon + 0.75;

                        $polygon = "POLYGON(($boundsSWLat $boundsSWLon, $boundsNELat $boundsSWLon, $boundsNELat $boundsNELon, $boundsSWLat $boundsNELon, $boundsSWLat $boundsSWLon))";

                        $sql_query = "SELECT tac
                        FROM poly_enbs
                        WHERE plmn = $plmn
                          AND rat = '$rat'
                          AND tac IS NOT NULL
                          AND MBRWithin(poly_coords, ST_GeomFromText('$polygon', 4326))
                        ORDER BY ((latitude - $sql_lat)*(latitude - $sql_lat) + (longitude - $sql_lon)*(longitude - $sql_lon)) ASC
                        LIMIT 1;";

                        $result = $conn->query($sql_query);
                        $row = $result?->fetch_row();
                    }

                    $value = $row[0] ?? null;
                }
            }

            if (@${@$key} != $value && $key != "evidence_score" && $key != "edittag" && $key != "latitude" && $key != "longitude" && $key != "edit_history" && @$key != "edit_lock" && @$key != "id" && @$key != "new" && @$key != "date_added" && $key != "multiplier") {
                if (in_array($key, $intFields, true) && ($value === null || trim((string)$value) === '')) {
                    $sql_edit .= "$key = NULL, ";
                } elseif (strpos($key, 'sv') === false) {
                    $sql_edit .= "$key = '" . mysqli_real_escape_string($conn, (string)$value) . "', ";
                } else {
                    $sql_edit .= "$key = '" . mysqli_real_escape_string($conn, str_replace("https://", "", (string)$value)) . "', ";
                }
                include "history.php";
            }

            if ($value !== null) {
                ${$value} = @$_POST[$value];
            }
        }
    }
}

if (!isset($thrownError) && strlen($sql_edit) != 14) { // Ensure we don't send an empty "UPDATE db SET " query.
    $sql_edit .= "edit_date = '" . date("Y-m-d H") . "', ";
    $sql_edit .= "edit_userid = '" . $userID . "', ";
    $sql_edit .= "edit_username = '" . $username . "', ";

    if (@$pci_removed_note == "true") @$vals .= "PCIs removed." . PHP_EOL;
    if (@$pci_updated_note == "true") @$vals .= "PCIs updated." . PHP_EOL;

    // Update coords in case location was modified.
    $sql_edit .= "coords = ST_GeomFromText('POINT(" . mysqli_real_escape_string($conn, $tmp_latitude) . " " . mysqli_real_escape_string($conn, $tmp_longitude) . ")', 4326), ";

    if (isset($_POST['new'])) {
        $edit_history_value = "$edit_history" . "————— " . date("Y-m-d H:i") . " | $username created —————" . PHP_EOL . "$vals";
        $sql_edit .= " edit_history = '" . mysqli_real_escape_string($conn, $edit_history_value) . "' WHERE id = $id";
    } else {
        if ($edit_date != date("Y-m-d H") || $edit_userid != $userID) {
            $edit_history_value = "$edit_history" . "————————— " . date("Y-m-d H:i") . " | $username —————————" . PHP_EOL . "$vals";
            $sql_edit .= " edit_history = '" . mysqli_real_escape_string($conn, $edit_history_value) . "' WHERE id = $id";
        } else {
            $edit_history_value = "$edit_history" . "$vals";
            $sql_edit .= " edit_history = '" . mysqli_real_escape_string($conn, $edit_history_value) . "' WHERE id = $id";
        }
    }

    try {
        mysqli_query($conn, $sql_edit);
        include "read_data.php";
    } catch (mysqli_sql_exception $e) {
        $thrownError = $e->getMessage();
        foreach ($_POST as $key => $value) {
            $$key = $value;
        }
    }
}
?>