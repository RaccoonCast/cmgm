<?php
$curr_userIP = $_SERVER["REMOTE_ADDR"] ?? '';

if (!defined('SITE_ROOT')) {
    define('SITE_ROOT', $_SERVER['DOCUMENT_ROOT']);
}

include SITE_ROOT . "/includes/functions/sqlpw.php";

// Grab alphanumeric userID from cookie or POST, or null if absent.
if (isset($_COOKIE['userID'])) {
    $cookie_userID = preg_replace("/[^a-zA-Z0-9]/", '', $_COOKIE['userID']);
} elseif (isset($_POST['polyUserID'])) {
    $cookie_userID = preg_replace("/[^a-zA-Z0-9]/", '', $_POST['polyUserID']);
} else {
    $cookie_userID = null;
}

// Only query MySQL when we actually have a non-empty userID.
if (!isset($_GET['switchUser']) && !empty($cookie_userID)) {
    $sql = "SELECT * FROM userID WHERE userID = '$cookie_userID' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && ($row = $result->fetch_assoc())) {
        foreach ($row as $key => $value) {
            if ($key !== "id") {
                $$key = $value;

                if (($_COOKIE[$key] ?? null) !== (string)$value) {
                    set_safe_cookie($key, $value);
                }

                if (@$debug_flag == "3") {
                    echo basename(__FILE__) . ": Setting \${$key} = '{$value}'<br>";
                }
            }
        }
    }
}

// No matching row found -> newIP.php or guest defaults.
if (!isset($userIP)) {
    if (!isset($allowGuests)) {
        include "newIP.php";
    }
    if (isset($allowGuests)) {
        $userID = "guest";
        $theme = "black";
        $default_carrier = "ATT";
        $accent_color = "ff0000";
        $gmaps_util = "0";
        $debug_flag = "0";
        $prefLocType = "gps";
        $cm_mapType = "osm_street";
        $cm_zoom = "18";
        $cm_groupTowers = "false";
        $cm_showLabels = "true";
        $cm_showLowAcc = "true";
        $default_latitude = "41.87846175857693";
        $default_longitude = "-87.62886586726619";
        $gmaps_api_key_access = "false";
        $cmgm_edit_hide_edit_history = "false";
        $cmgm_edit_history_compact = "false";
        $cmgm_edit_pinspace_warn = "false";
        $cmgm_edit_override_panels_widths = "false";
        $cmgm_edit_panel1_width = "55.995";
        $cmgm_edit_panel2_width = "43.995";
        $map_map_pin_limit = "550";
        $map_edit_pin_limit = "100";
        $map_map_mobile_pin_limit = "300";
        $map_edit_mobile_pin_limit = "25";
    }
}

if (($userID ?? 'guest') !== "guest" && !empty($cookie_userID)) {
    $ipChanged   = ($curr_userIP !== $userIP);
    $newDayVisit = (substr((string)@$last_date, 0, 10) !== date('Y-m-d'));

    // Run at most ONE update, only when the IP changed or it's a new day.
    if (!isset($allowGuests) && ($ipChanged || $newDayVisit)) {
        $escIP = mysqli_real_escape_string($conn, $curr_userIP);
        mysqli_query($conn, "UPDATE userID SET userIP = '$escIP' WHERE userID = '$cookie_userID' LIMIT 1");
    }

    if (($gmaps_api_key_access ?? '') === 'true') {
        $maps_api_key = file_get_contents(SITE_ROOT . "/secret_maps_api_key.hiddenpass");
    }
}
?>