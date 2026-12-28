<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
define('CMGM_PERSISTENT_SQL', true);
header("Access-Control-Allow-Origin: https://www.cellmapper.net");
include '../../functions.php';



function towerTypeResponse(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    towerTypeResponse(405, ['error' => 'POST required.']);
}

if (!isset($userID) || $userID === 'guest') {
    towerTypeResponse(403, ['error' => 'Authentication required.']);
}

$plmn = trim((string)($_POST['plmn'] ?? ''));
$rat = strtoupper(trim((string)($_POST['rat'] ?? '')));
$enb = trim((string)($_POST['enb'] ?? ''));
$towerType = strtoupper(trim((string)($_POST['tower_type'] ?? '')));
$validTowerTypes = ['MACRO', 'MICRO', 'DECOMMISSIONED', 'DAS', 'PICO', 'COW'];

// Restore flag (POST only, requires exact 'true')
$isRestore = ($_POST['restore'] ?? null) === 'true';

// Move parameters (optional; both lat and lon must be supplied together)
$rawLat = $_POST['latitude'] ?? '';
$rawLon = $_POST['longitude'] ?? '';
$isMove = !$isRestore && ($rawLat !== '' || $rawLon !== '');

if (isset($_POST['cm_tower_mover_id'])) $cmTowerMoverIdRaw = $_POST['cm_tower_mover_id'];

if (!preg_match('/^\d{5,6}$/', $plmn)) {
    towerTypeResponse(400, ['error' => 'Invalid PLMN.']);
}
if (!in_array($rat, ['LTE', 'NR'], true)) {
    towerTypeResponse(400, ['error' => 'Invalid RAT.']);
}
if (!preg_match('/^\d+$/', $enb)) {
    towerTypeResponse(400, ['error' => 'Invalid site ID.']);
}

$cmLat = null;
$cmLon = null;
$towerMoverId = null;

if ($isMove) {
    if ($rawLat === '' || $rawLon === '' || !is_numeric($rawLat) || !is_numeric($rawLon)) {
        towerTypeResponse(400, ['error' => 'Valid latitude and longitude are both required when moving a tower.']);
    }
    $cmLat = (float)$rawLat;
    $cmLon = (float)$rawLon;

    if ($cmLat < -90.0 || $cmLat > 90.0 || $cmLon < -180.0 || $cmLon > 180.0) {
        towerTypeResponse(400, ['error' => 'Latitude or longitude out of range.']);
    }
    if (!preg_match('/^\d+$/', $cmTowerMoverIdRaw)) {
        towerTypeResponse(400, ['error' => 'Invalid tower mover ID.']);
    }
    $towerMoverId = (int)$cmTowerMoverIdRaw;
}

if (!$isRestore) {
    if ($towerType !== '') {
        if (!in_array($towerType, $validTowerTypes, true)) {
            towerTypeResponse(400, ['error' => 'Invalid tower type.']);
        }
        if ($rat === 'NR' && $towerType === 'DAS') {
            towerTypeResponse(400, ['error' => 'DAS is not available for NR sites.']);
        }
    } elseif (!$isMove) {
        towerTypeResponse(400, ['error' => 'Invalid tower type.']);
    }
}

$plmnNumber = (int)$plmn;
$enbNumber = (int)$enb;

$lookup = $conn->prepare(
    'SELECT cm_tower_type, cm_latitude, cm_longitude, cm_status, cm_tower_mover_id, location_type, poly_latitude, poly_longitude
     FROM poly_enbs
     WHERE plmn = ? AND rat = ? AND enb = ?
     LIMIT 1'
);
if (!$lookup) towerTypeResponse(500, ['error' => 'Could not prepare tower lookup.']);
$lookup->bind_param('isi', $plmnNumber, $rat, $enbNumber);
$lookup->execute();
$result = $lookup->get_result();
$tower = $result ? $result->fetch_assoc() : null;
$lookup->close();

if (!$tower) {
    towerTypeResponse(404, ['error' => 'Tower was not found.']);
}

$previousTowerType = $tower['cm_tower_type'];
$effectiveTowerType = $towerType !== '' ? $towerType : $previousTowerType;

if ($isRestore) {
    $update = $conn->prepare(
        'UPDATE poly_enbs
         SET
             cm_status = NULL,
             cm_tower_mover_id = NULL,
             cm_latitude = NULL,
             cm_longitude = NULL,
             latitude = poly_latitude,
             longitude = poly_longitude,
             location_type = CASE
                 WHEN location_type = 30 THEN 0
                 WHEN location_type = 31 THEN 1
                 WHEN location_type = 32 THEN 2
                 ELSE location_type
             END
         WHERE plmn = ?
           AND rat = ?
           AND enb = ?'
    );
    if (!$update) towerTypeResponse(500, ['error' => 'Could not prepare tower restore update.']);
    $update->bind_param('isi', $plmnNumber, $rat, $enbNumber);
} elseif ($isMove) {
    $update = $conn->prepare(
        'UPDATE poly_enbs
         SET
             cm_status = "pinned",
             cm_tower_mover_id = ?,
             cm_latitude = ?,
             cm_longitude = ?,
             cm_tower_type = ?,
             latitude = CASE
                 WHEN location_type NOT IN (40, 41, 42) THEN ?
                 ELSE latitude
             END,
             longitude = CASE
                 WHEN location_type NOT IN (40, 41, 42) THEN ?
                 ELSE longitude
             END,
             location_type = CASE
                 WHEN location_type = 0 THEN 30
                 WHEN location_type = 1 THEN 31
                 WHEN location_type = 2 THEN 32
                 ELSE location_type
             END
         WHERE plmn = ?
           AND rat = ?
           AND enb = ?'
    );
    if (!$update) towerTypeResponse(500, ['error' => 'Could not prepare tower move update.']);
    $update->bind_param(
        'iddsddisi',
        $towerMoverId,
        $cmLat,
        $cmLon,
        $effectiveTowerType,
        $cmLat,
        $cmLon,
        $plmnNumber,
        $rat,
        $enbNumber
    );
} else {
    $update = $conn->prepare('UPDATE poly_enbs SET cm_tower_type = ? WHERE plmn = ? AND rat = ? AND enb = ?');
    if (!$update) towerTypeResponse(500, ['error' => 'Could not prepare tower update.']);
    $update->bind_param('sisi', $effectiveTowerType, $plmnNumber, $rat, $enbNumber);
}

if (!$update->execute()) {
    $update->close();
    $errorMsg = $isRestore ? 'Tower restore update failed.' : ($isMove ? 'Tower move update failed.' : 'Tower type update failed.');
    towerTypeResponse(500, ['error' => $errorMsg]);
}
$update->close();

$response = [
    'ok' => true,
    'plmn' => $plmnNumber,
    'rat' => $rat,
    'enb' => $enbNumber,
    'previous_tower_type' => $previousTowerType,
    'tower_type' => $effectiveTowerType,
    'moved' => $isMove,
    'restored' => $isRestore
];

if ($isRestore) {
    $response['previous_cm_latitude'] = $tower['cm_latitude'];
    $response['previous_cm_longitude'] = $tower['cm_longitude'];
    $response['previous_cm_status'] = $tower['cm_status'];
    $response['previous_cm_tower_mover_id'] = $tower['cm_tower_mover_id'];
    $response['latitude'] = $tower['poly_latitude'];
    $response['longitude'] = $tower['poly_longitude'];
} elseif ($isMove) {
    $response['previous_cm_latitude'] = $tower['cm_latitude'];
    $response['previous_cm_longitude'] = $tower['cm_longitude'];
    $response['cm_latitude'] = $cmLat;
    $response['cm_longitude'] = $cmLon;
    $response['cm_tower_mover_id'] = $towerMoverId;
}

towerTypeResponse(200, $response);