<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Cache-Control: post-check=0, pre-check=0', FALSE);
header('Pragma: no-cache');

define('CMGM_PERSISTENT_SQL', true);
include "../../functions.php";
include "get_param.php";

if ((empty($lte_body) && empty($nr_body)) || empty($plmn)) {
    echo json_encode(["error" => "Missing eNB or PLMN"]);
    exit;
}

$where = "";

if (!empty($lte_body)) {
    $where .= "(enb IN ($lte_body) AND plmn = $plmn AND rat = 'LTE')";
}

if (!empty($nr_body)) {
    if (!empty($where)) {
        $where .= " OR ";
    }

    $where .= "(enb IN ($nr_body) AND plmn = $plmn AND rat = 'NR')";
}

$sql_query = "SELECT
                plmn, rat, enb, tac, cells,
                latitude, longitude,
                cm_latitude, cm_longitude,
                cm_tower_type, cm_status, cm_tower_mover_id,
                location_type, poly_latitude, poly_longitude,
                oldest_date, newest_date, score, reach, last_sync
              FROM poly_enbs
              WHERE ($where)";
$conn->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, true);
$result = $conn->query($sql_query);

if (!$result) {
    echo json_encode(["error" => $conn->error]);
    exit;
}

$data = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);