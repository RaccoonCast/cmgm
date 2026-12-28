<?php
if (isset($id) && ctype_digit((string)$id)) {
    $idInt = (int)$id;
    $res = mysqli_query($conn, "SELECT * FROM db WHERE id = $idInt LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) {
        foreach ($row as $key => $value) {
            $$key = $value;
        }
    }
}
?>
<?php
// Check extra_a–extra_f for an existing poly link
$existingPolySrc = null;
if (!empty($latitude)) {
    foreach ([$extra_a ?? '', $extra_b ?? '', $extra_c ?? '', $extra_d ?? '', $extra_e ?? '', $extra_f ?? ''] as $val) {
        $val = trim((string)$val);
        if (str_starts_with($val, 'https://cmgm.us/poly/')) {
            $parts = parse_url($val);
            $params = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $params);
            }
            $params['hidePolyForm'] = '';
            $params['marker_latitude'] = (string)$latitude;
            $params['marker_longitude'] = (string)$longitude;
            $params['cachebuster'] = (string)(int)(microtime(true) * 1000);
            $existingPolySrc = ($parts['path'] ?? '/poly/') . '?' . http_build_query($params);
            break;
        }
    }
}

// PHP port of getCarrierCellList()
$polyPlmn = null;
$polyCellList = null;
$cfgCarrier = $carrier ?? 'Unknown';
$cfgSector  = $sector_configuration ?? '3-sector';
$cfgSplit   = $split_sector ?? 'false';
$cfgEnb     = (string)($LTE_1 ?? 0);
$cfgTac     = (string)($region_lte ?? 0);

if ($cfgCarrier === 'ATT') {
    $polyPlmn = 310410;
    if ($cfgSplit === 'true') {
        $polyCellList = [8, 9, 10, 11, 12, 13, 15, 16, 17, 18, 19, 20];
    } elseif (str_starts_with($cfgSector, '4')) {
        $polyCellList = [8, 9, 10, 11, 15, 16, 17, 18];
    } elseif (str_starts_with($cfgSector, '2')) {
        $polyCellList = [8, 9, 15, 16];
    } else {
        $polyCellList = [8, 9, 10, 15, 16, 17];
    }
} elseif ($cfgCarrier === 'T-Mobile') {
    $polyPlmn = 310260;
    $polyCellList = str_starts_with($cfgSector, '4') ? [1, 2, 3, 4]
                  : (str_starts_with($cfgSector, '2') ? [1, 2] : [1, 2, 3]);
    if (str_contains($cfgSector, '+')) {
        array_push($polyCellList, 10, 12);
    }
} elseif ($cfgCarrier === 'Verizon') {
    $polyPlmn = 311480;
    $polyCellList = str_starts_with($cfgSector, '4') ? [1, 2, 3, 4]
                  : (str_starts_with($cfgSector, '2') ? [1, 2] : [1, 2, 3]);
}

// Kick off /poly/web.php immediately in <head> when no existing poly link was found
if (!empty($latitude) && $existingPolySrc === null && $polyPlmn !== null && $cfgEnb !== '0' && $cfgEnb !== '') {
    $postFields = [
        'eNB'           => $cfgEnb,
        'tac'           => $cfgTac,
        'plmn'          => (string)$polyPlmn,
        'rat'           => 'LTE',
        'cellListDepri' => implode(',', $polyCellList),
    ];
    echo '<script>window.__polyPromise = fetch("/poly/web.php", {'
       . 'method: "POST",'
       . 'body: new URLSearchParams(' . json_encode($postFields) . '),'
       . 'signal: AbortSignal.timeout(4000)'
       . '}).then(r => r.json()).catch(() => null);</script>';
}
?>