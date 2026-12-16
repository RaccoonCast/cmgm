<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
define('CMGM_PERSISTENT_SQL', true);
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

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    towerTypeResponse(403, ['error' => 'Invalid request source.']);
}

$plmn = trim((string)($_POST['plmn'] ?? ''));
$rat = strtoupper(trim((string)($_POST['rat'] ?? '')));
$enb = trim((string)($_POST['enb'] ?? ''));
$towerType = strtoupper(trim((string)($_POST['tower_type'] ?? '')));
$validTowerTypes = ['MACRO', 'MICRO', 'DECOMMISSIONED', 'DAS', 'PICO', 'COW'];

if (!preg_match('/^\d{5,6}$/', $plmn)) {
    towerTypeResponse(400, ['error' => 'Invalid PLMN.']);
}
if (!in_array($rat, ['LTE', 'NR'], true)) {
    towerTypeResponse(400, ['error' => 'Invalid RAT.']);
}
if (!preg_match('/^\d+$/', $enb)) {
    towerTypeResponse(400, ['error' => 'Invalid site ID.']);
}
if (!in_array($towerType, $validTowerTypes, true)) {
    towerTypeResponse(400, ['error' => 'Invalid tower type.']);
}
if ($rat === 'NR' && $towerType === 'DAS') {
    towerTypeResponse(400, ['error' => 'DAS is not available for NR sites.']);
}

$plmnNumber = (int)$plmn;
$enbNumber = (int)$enb;

$lookup = $conn->prepare('SELECT cm_tower_type FROM poly_enbs WHERE plmn = ? AND rat = ? AND enb = ? LIMIT 1');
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
$update = $conn->prepare('UPDATE poly_enbs SET cm_tower_type = ? WHERE plmn = ? AND rat = ? AND enb = ?');
if (!$update) towerTypeResponse(500, ['error' => 'Could not prepare tower update.']);
$update->bind_param('sisi', $towerType, $plmnNumber, $rat, $enbNumber);

if (!$update->execute()) {
    $update->close();
    towerTypeResponse(500, ['error' => 'Tower type update failed.']);
}
$update->close();

towerTypeResponse(200, [
    'ok' => true,
    'plmn' => $plmnNumber,
    'rat' => $rat,
    'enb' => $enbNumber,
    'previous_tower_type' => $previousTowerType,
    'tower_type' => $towerType
]);
