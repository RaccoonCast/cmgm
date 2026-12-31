<?php
// Location Types:
// 0: Average'd location from poly cells, could be adv_lat/adv_lon or simple lat/lon. The only important distinction is this is never a true verified location.
// 1: Apple's perfect surro location, quite reliably the exact location.
// 2: eNB has a Apple PS location, however, it is more than ~5 miles away from the average location of non-PS cells. The perfect surro is likely stale.
// 3: Pinned location from CellMapper
// 4: Pinned location from CMGM

function calculateMiles($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 3959; // Radius of Earth in Miles
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * asin(sqrt($a));
    return $earthRadius * $c;
}
function buildCappedPolygon($boundsNELat, $boundsNELon, $boundsSWLat, $boundsSWLon, $centerLat, $centerLon, $capLatDistance, $capLonDistance) {
    // Apply independent lat/lon caps
    $microNELat = min($boundsNELat, $centerLat + $capLatDistance);
    $microNELon = min($boundsNELon, $centerLon + $capLonDistance);
    $microSWLat = max($boundsSWLat, $centerLat - $capLatDistance);
    $microSWLon = max($boundsSWLon, $centerLon - $capLonDistance);

    return "POLYGON(($microSWLat $microSWLon, $microNELat $microSWLon, $microNELat $microNELon, $microSWLat $microNELon, $microSWLat $microSWLon))";
}

function parseEnbFilterToken($token) {
    if (preg_match('/^(\d+)(x+)$/i', $token, $matches)) {
        $wildcardLength = strlen($matches[2]);
        return [
            'range' => true,
            'start' => $matches[1] . str_repeat('0', $wildcardLength),
            'end' => $matches[1] . str_repeat('9', $wildcardLength)
        ];
    }

    if (preg_match('/^(\d+)-(\d+)$/', $token, $matches)) {
        return [
            'range' => true,
            'start' => $matches[1],
            'end' => $matches[2]
        ];
    }

    return [
        'range' => false,
        'value' => (int) $token
    ];
}

// Get variables needed
include "get_param.php";

// Start query build, identify whether working with LPB/LPE/LPBE.
// $tableName = $view_mode == "cells" ? 'testenv_local_poly_beta' : 'testenv_local_poly_enbs';
$tableName = $view_mode == "cells" ? 'local_poly_beta' : 'poly_enbs';

$basic_keys = $keys = $view_mode !== "cells" ? "plmn,rat,enb,tac,cells,location_type,oldest_date,newest_date" : "enb,cell AS cells,cell_id,plmn,rat,tac,latitude,longitude,date_of_info";
if ($view_mode !== "cells") {
    $keys = $basic_keys . ",poly_latitude AS latitude,poly_longitude AS longitude";
}

if (isset($getScore)) $keys .= ",score";

// Filter 1: PLMN
$blacklist = [311580, 311588, 311589];
$include = $exclude = [];

if ($plmn !== null) {
    foreach (explode(',', $plmn) as $val) {
        $val = trim($val);
        // Extract numbers; if valid/non-zero, route to include or exclude
        if ($num = (int) preg_replace('/\D/', '', $val)) {
            $val[0] === '!' ? $exclude[] = $num : $include[] = $num;
        }
    }

    if ($include) $whereFilters .= "plmn IN (" . implode(',', $include) . ") ";
    if ($exclude) {
        if ($include) $whereFilters .= "AND ";
        $whereFilters .= "plmn NOT IN (" . implode(',', $exclude) . ") ";
    }
}

// Check if any blacklisted PLMNs are still possible after filtering
$possible = $include ? array_intersect($include, $blacklist) : $blacklist;

if (array_diff($possible, $exclude)) {
    if ($whereFilters !== null) $whereFilters .= "AND ";
    $whereFilters .= "NOT (plmn IN (" . implode(',', $blacklist) . ") AND tac > 10000) ";
}

// Filter 2: Date Filtering
$date_of_info = $oldest_date; // Rename oldest_date to date_of_info for Cells mode.
$dateKeys = $view_mode !== "cells" ? ['oldest_date', 'newest_date'] : ['date_of_info'];

foreach ($dateKeys as $key) {
    $val = $$key;

    if ($val === null) {
        continue;
    }

    if (strpos($val, ',') !== false) {
        $strings = explode(',', $val);

        $start = date("Y-m-d", strtotime($strings[0]));
        $end   = date("Y-m-d", strtotime($strings[1]));

        $whereFilters .= "AND ($key >= '$start' AND $key <= '$end') ";
    }
    elseif ($val[0] === '>') {
        $whereFilters .= "AND $key >= '" . date("Y-m-d", strtotime(substr($val, 1))) . "' ";
    }
    elseif ($val[0] === '<') {
        $whereFilters .= "AND $key <= '" . date("Y-m-d", strtotime(substr($val, 1))) . "' ";
    }
    elseif ($val[0] === '!') {
        $trimChar = substr($val, 1);
        $whereFilters .= "AND ($key NOT LIKE '%$trimChar%')";
    }
    else {
        $whereFilters .= "AND ($key LIKE '%$val%') ";
    }
}

// Filter 3: Within distance.
if ($radius !== null) {
    $whereFilters .= "AND $distanceExpr <= $radius ";
}

// Filter 4: Rat
if ($rat !== null) {
    $whereFilters .= "AND RAT = '$rat' ";
}

// Filter 5: Tac
if ($tacs_allow_list !== null) {
    $tacs_allow_listArray = explode(',', $tacs_allow_list);
    $tacConditions = [];

    foreach ($tacs_allow_listArray as $range) {
        if (strpos($range, '-') !== false) {
            $bounds = explode('-', $range);
            if (count($bounds) == 2) {
                $start = (int)$bounds[0];
                $end   = (int)$bounds[1];
                $tacConditions[] = "tac BETWEEN $start AND $end";
            }
        } else {
            $tacConditions[] = "tac = $range";
        }
    }
    if (!empty($tacConditions)) {
        $whereFilters .= "AND (" . implode(' OR ', $tacConditions) . ") ";
    }
}
if ($tacs_block_list !== null) {
    $tacs_block_listArray = explode(',', $tacs_block_list);
    $tacConditions = [];

    foreach ($tacs_block_listArray as $range) {
        if (strpos($range, '-') !== false) {
            $bounds = explode('-', $range);
            if (count($bounds) == 2) {
                $start = (int)$bounds[0];
                $end   = (int)$bounds[1];
                $tacConditions[] = "tac NOT BETWEEN $start AND $end";
            }
        } else {
            $tacConditions[] = "tac != $range";
        }
    }
    if (!empty($tacConditions)) {
        $whereFilters .= "AND (" . implode(' AND ', $tacConditions) . ") ";
    }
}

// Filter 5.5 Consider removing box cap if TAC filter is ultra-specific
if (!$bypassBoxCap && $tacs_allow_list !== null) {
    $tacTokens = explode(',', $tacs_allow_list);
    $hasRange = false;
    foreach ($tacTokens as $t) {
        if (strpos($t, '-') !== false) $hasRange = true;
    }
    if (!$hasRange && count($tacTokens) <= 5) {
        $bypassBoxCap = true;
    }
}

// Filter 6: By eNB Range (eNB allow_list ranges) & box cap bypass check
if ($enb_allow_list !== null) {
    $enbAllowArray = preg_split('/[\s,]+/', trim($enb_allow_list));
    $enbConditions = [];
    $maxEnbSpan = 0;

    foreach ($enbAllowArray as $token) {
        $parsed = parseEnbFilterToken($token);
        if ($parsed['range']) {
            $enbConditions[] = "enb BETWEEN {$parsed['start']} AND {$parsed['end']}";
            $maxEnbSpan += ((int)$parsed['end'] - (int)$parsed['start']);
        } else {
            $enbConditions[] = "enb = {$parsed['value']}";
        }
    }

    if (!empty($enbConditions)) {
        $whereFilters .= "AND (" . implode(' OR ', $enbConditions) . ") ";
    }

    // Exact IDs (span 0) or relatively small ranges (e.g., <= 500 IDs)
    if ($maxEnbSpan <= 500) {
        $bypassBoxCap = true;
    }
}

// eNB blocklist ranges
if ($enb_block_list !== null) {
    $enbBlockArray = preg_split('/[\s,]+/', trim($enb_block_list));
    $enbConditions = [];

    foreach ($enbBlockArray as $token) {
        $parsed = parseEnbFilterToken($token);
        if ($parsed['range']) {
            $enbConditions[] = "enb NOT BETWEEN {$parsed['start']} AND {$parsed['end']}";
        } else {
            $enbConditions[] = "enb != {$parsed['value']}";
        }
    }

    if (!empty($enbConditions)) {
        $whereFilters .= "AND (" . implode(' AND ', $enbConditions) . ") ";
    }
}


// Filter 7: Cell filtering (space-separated string column)
// Allowlist
if ($cells_allow_list !== null && $view_mode !== "cells") {
    $list = str_replace(' ', ',', $cells_allow_list);

    if ($list !== '') {
        $whereFilters .= "AND (" . implode(' OR ', array_map(fn($c) => "FIND_IN_SET('$c', REPLACE(cells, ' ', ','))", explode(',', $list))) . ") ";
    }
} elseif ($cells_allow_list !== null && $cells_allow_list !== '') {
    $cells = array_map('intval', explode(',', $cells_allow_list));
    $conditions = array_map(fn($cell) => "cell = $cell", $cells);
    $whereFilters .= 'AND (' . implode(' OR ', $conditions) . ') ';
}

// Blocklist (must match none)
if ($cells_block_list !== null && $view_mode !== "cells") {
    $list = str_replace(' ', ',', $cells_block_list);

    if ($list !== '') {
        $whereFilters .= "AND NOT (" . implode(' OR ', array_map(fn($c) => "FIND_IN_SET('$c', REPLACE(cells, ' ', ','))", explode(',', $list))) . ") ";
    }
} elseif ($cells_block_list !== null && $cells_block_list !== '') {
    $cells = array_map('intval', explode(',', $cells_block_list));
    $conditions = array_map(fn($cell) => "cell = $cell", $cells);
    $whereFilters .= ' AND NOT (' . implode(' OR ', $conditions) . ') ';
}

// Filter 8: Cell quantity
if ($cells_quantity !== null) {
    $expr = "(LENGTH(TRIM(cells)) - LENGTH(REPLACE(TRIM(cells), ' ', '')) + 1)";
    $val = (int)$cells_quantity;

    if ($cells_quantity[0] === '>') {
        $val = (int)substr($cells_quantity, 1);
        $whereFilters .= "AND ($expr) > $val ";

    } elseif ($cells_quantity[0] === '<') {
        $val = (int)substr($cells_quantity, 1);
        $whereFilters .= "AND ($expr) < $val ";

    } else {
        $whereFilters .= "AND ($expr) = $val ";
    }
}

// Filter 9: Score
if ($score !== null) {
    $score = trim($score);

    if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $score, $m)) {
        $min = (int)$m[1];
        $max = (int)$m[2];

        $whereFilters .= "AND score BETWEEN $min AND $max ";
    } else {
        if (substr($score, 0, 1) !== '<' &&
            substr($score, 0, 1) !== '>') {
            $score = "= $score";
        }

        $whereFilters .= "AND (score $score OR score IS NULL) ";
    }
}

// Filter 10: Reach
if ($reach !== null) {
    $reach = trim($reach);

    if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $reach, $m)) {
        $min = (int)$m[1];
        $max = (int)$m[2];

        $whereFilters .= "AND reach BETWEEN $min AND $max ";
    } else {
        if (substr($reach, 0, 1) !== '<' &&
            substr($reach, 0, 1) !== '>') {
            $reach = "= $reach";
        }

        $whereFilters .= "AND (reach $reach OR reach IS NULL) ";
    }
}

// Filter 11: CM Filters
if ($view_mode == "cm") {
    $cmIncludes = $cm_includes === null ? [] : explode(',', $cm_includes);
    $cmexcludes = $cm_excludes === null ? [] : explode(',', $cm_excludes);

    $validTowerTypes = ['DAS', 'PICO', 'COW', 'DECOMMISSIONED', 'MICRO'];

    // Includes: Chained with AND (must match all selected types)
    $activeIncludes = array_intersect($cmIncludes, $validTowerTypes);
    if (!empty($activeIncludes)) {
        $quotedIncludes = array_map(function($type) { return "'$type'"; }, $activeIncludes);
        $whereFilters .= "AND cm_tower_type IN (" . implode(", ", $quotedIncludes) . ") ";
    }

    // excludes: Must not match these types (preserving the legacy style allowing NULLs)
    $activeexcludes = array_intersect($cmexcludes, $validTowerTypes);
    if (!empty($activeexcludes)) {
        $quotedExcludes = array_map(function($type) { return "'$type'"; }, $activeexcludes);
        $whereFilters .= "AND (cm_tower_type NOT IN (" . implode(", ", $quotedExcludes) . ") OR cm_tower_type IS NULL) ";
    }

    // Location Type Definitions & Mapping
    $locationTypesMap = [
        'PERFECTSURRO' => ['31', '41', '1'],
        'CMGMPINNED'   => ['40', '41', '42'],
        'CMPINNED'     => ['30', '31', '32']
    ];

    // Location Type Includes
    $includeLocTypes = [];
    foreach ($locationTypesMap as $key => $types) {
        if (in_array($key, $cmIncludes)) {
            $includeLocTypes = array_merge($includeLocTypes, $types);
        }
    }
    $includeLocTypes = array_unique($includeLocTypes);
    if (!empty($includeLocTypes)) {
        $escapedTypes = implode("', '", $includeLocTypes);
        $whereFilters .= "AND location_type IN ('$escapedTypes') ";
    }

    // Location Type Excludes
    $excludeLocTypes = [];
    foreach ($locationTypesMap as $key => $types) {
        if (in_array($key, $cmexcludes)) {
            $excludeLocTypes = array_merge($excludeLocTypes, $types);
        }
    }
    $excludeLocTypes = array_unique($excludeLocTypes);
    if (!empty($excludeLocTypes)) {
        $escapedTypes = implode("', '", $excludeLocTypes);
        $whereFilters .= "AND location_type NOT IN ('$escapedTypes') ";
    }

    // Mapped Status Filters
    if (in_array('MAPPED', $cmIncludes)) {
        $whereFilters .= "AND cm_status <> 'UNMAPPED' ";
    }
    if (in_array('MAPPED', $cmexcludes)) {
        $whereFilters .= "AND cm_status = 'UNMAPPED' ";
    }
}


// Filter 50: Location (latitude & longitude)
$whereFiltersLocation = $whereFiltersPolyLocation = $whereFiltersCmLocation = '';
$estimatedRows = $targetRows = $densityShrink = null;

if ($boundsNELat !== null && $boundsNELon !== null && $boundsSWLat !== null && $boundsSWLon !== null) {
    // Calculate Distances & Center Point
    $latDiff = abs($boundsNELat - $boundsSWLat);
    $lonDiff = abs($boundsNELon - $boundsSWLon);

    $centerLat = ($boundsNELat + $boundsSWLat) / 2;
    $centerLon = ($boundsNELon + $boundsSWLon) / 2;

    // Increase bounding box for mini
    if (isset($_GET['mini'])) {
        // ~10 mile bounding box (~20 mile wide bounding box)
        $miniRadius = 0.15;

        // Expand coordinates while clamping to valid lat/lon Earth boundaries
        $boundsNELat = min(90, $centerLat + $miniRadius);
        $boundsSWLat = max(-90, $centerLat - $miniRadius);
        $boundsNELon = min(180, $centerLon + $miniRadius);
        $boundsSWLon = max(-180, $centerLon - $miniRadius);

        // Recalculate diffs for any downstream logic
        $latDiff = abs($boundsNELat - $boundsSWLat);
        $lonDiff = abs($boundsNELon - $boundsSWLon);
    }

    // Reduce bounding box size if conditions for reducing are met.
    if ($limit !== 0 && !$bypassBoxCap) {
        $baseCap = null;
        $maxDiff = max($latDiff, $lonDiff); // Find the dominant axis
        // Determine the base cap distance using the dominant axis
        $minTrigger = ($view_mode === 'cells') ? 0.25 : 0.35;

        if ($limit <= 50000 && $maxDiff > $minTrigger) {
        if ($view_mode !== 'cells') {
                $baseCap = match (true) {
                    $limit > 7499 => 6.75, 
                    $limit > 2999 => 4.0,
                    $limit > 450  => 2.25,
                    default       => 1.0,
                };
            } else {
                $baseCap = match (true) {
                    $limit > 7499 => 4.75, 
                    $limit > 2999 => 2.75, 
                    $limit > 450  => 1.75,
                    default       => 0.70,
                };
            }
        }

        if ($baseCap !== null) {
            // Load 1° x 1° tower density grid (cached in OPcache)
            static $densityGrid = null;
            if ($densityGrid === null) {
                $gridPath = 'density_grid.php';
                $densityGrid = is_file($gridPath) ? (require $gridPath) : [];
            }

            $cosLat = max(0.2, cos(deg2rad($centerLat)));

            if ($densityGrid) {
                $centerBin = (int) floor($centerLat) . ',' . (int) floor($centerLon);
                $centerDensity = $densityGrid[$centerBin] ?? 0;

                // Smooth ramp from rural (<=500 towers/bin) to ultra-urban (>=10000 towers/bin)
                $t = max(0.0, min(1.0, ($centerDensity - 500) / (10000 - 500)));

                if ($view_mode === 'cells') {
                    $baseMult = 0.75 - ($t * (0.75 - 0.10)); // 0.75 rural -> 0.10 ultra-urban
                    $plmnMult = 3.00 - ($t * (3.00 - 1.80)); // 3.00 rural -> 1.80 ultra-urban
                } else {
                    $baseMult = 3.00 - ($t * (3.00 - 1.35)); // 3.00 rural -> 1.35 ultra-urban
                    $plmnMult = 3.00 - ($t * (3.00 - 1.80)); // 3.00 rural -> 1.80 ultra-urban
                }

                $targetRows = $limit * $baseMult;
                if ($plmn !== null) $targetRows *= $plmnMult;
                if ($rat !== null) $targetRows *= 1.50;
                if ($score !== null) $targetRows *= 1.50;
                if ($reach !== null) $targetRows *= 1.50;
                if ($enb_allow_list !== null) $targetRows *= 2.50;
                if ($enb_block_list !== null) $targetRows *= 1.50;
                if ($tacs_allow_list !== null) $targetRows *= 3.00;
                if ($tacs_block_list !== null) $targetRows *= 1.50;
                if ($cells_allow_list !== null) $targetRows *= 2.00;
                if ($cells_block_list !== null) $targetRows *= 1.50;
                if ($oldest_date !== null) $targetRows *= 1.75;
                if ($cells_quantity !== null) $targetRows *= 2.00;
                if ($newest_date !== null) $targetRows *= 1.75;

                $minCap = 0.05;
                $maxCap = $baseCap * 5.0;
                $maxHalfLat = min($maxCap, $latDiff * 0.5);
                $maxHalfLon = min($maxCap / $cosLat, $lonDiff * 0.5);

                // Expand outward from the center until overlap-weighted bins hit $targetRows
                $halfLat = $minCap;
                $estimatedRows = 0;

                while ($halfLat <= $maxHalfLat) {
                    $halfLon = min($halfLat / $cosLat, $maxHalfLon);

                    $boxSWLat = max($boundsSWLat, $centerLat - $halfLat);
                    $boxNELat = min($boundsNELat, $centerLat + $halfLat);
                    $boxSWLon = max($boundsSWLon, $centerLon - $halfLon);
                    $boxNELon = min($boundsNELon, $centerLon + $halfLon);

                    $minLa = (int) floor($boxSWLat);
                    $maxLa = (int) floor($boxNELat);
                    $minLo = (int) floor($boxSWLon);
                    $maxLo = (int) floor($boxNELon);

                    $estimatedRows = 0;
                    for ($la = $minLa; $la <= $maxLa; $la++) {
                        $overlapLat = min($boxNELat, $la + 1) - max($boxSWLat, $la);
                        for ($lo = $minLo; $lo <= $maxLo; $lo++) {
                            $overlapLon = min($boxNELon, $lo + 1) - max($boxSWLon, $lo);
                            $estimatedRows += ($densityGrid["$la,$lo"] ?? 0) * ($overlapLat * $overlapLon);
                        }
                    }

                    if ($estimatedRows >= $targetRows || $halfLat >= $maxHalfLat) {
                        break;
                    }

                    $halfLat = min($maxHalfLat, $halfLat * 1.25);
                }

                $capLatDistance = $halfLat;
                $capLonDistance = min($halfLat / $cosLat, $maxHalfLon);
                $densityShrink = round($capLatDistance / max(0.001, $latDiff * 0.5), 4);
            } else {
                // Fallback if density grid is unavailable
                if ($plmn !== null) $baseCap *= 1.30;
                if ($rat !== null) $baseCap *= 1.10;
                $capLatDistance = min($baseCap, $latDiff * 0.5);
                $capLonDistance = min($baseCap / $cosLat, $lonDiff * 0.5);
            }

            $searchPolygon = buildCappedPolygon(
                $boundsNELat, $boundsNELon,
                $boundsSWLat, $boundsSWLon,
                $centerLat, $centerLon,
                $capLatDistance, $capLonDistance
            );
        }
    }

    // Bounding box not limited by previous if blocks, set bounding box to be equal to the user's bounding box.
    if (!isset($searchPolygon)) $searchPolygon = "POLYGON(($boundsSWLat $boundsSWLon, $boundsNELat $boundsSWLon, $boundsNELat $boundsNELon, $boundsSWLat $boundsNELon, $boundsSWLat $boundsSWLon))";

    match ($view_mode) {
        'cells' => $whereFiltersLocation .= "AND MBRWithin(coords, ST_GeomFromText('$searchPolygon', 4326)) ",
        'cm'    => $whereFiltersCmLocation = "AND MBRWithin(cm_coords, ST_GeomFromText('$searchPolygon', 4326))",
        default => $whereFiltersPolyLocation = "AND MBRWithin(poly_coords, ST_GeomFromText('$searchPolygon', 4326)) ",
    };
} elseif ($latitude !== null && $longitude !== null) {
    // OPTION B: Haversine Formula)
    $distanceExpr = "(3959 * 2 * ASIN(SQRT(
        POWER(SIN(RADIANS(latitude - $latitude) / 2), 2) +
        COS(RADIANS($latitude)) * COS(RADIANS(latitude)) *
        POWER(SIN(RADIANS(longitude - $longitude) / 2), 2)
    )))";
}

// Filter 97: Set limit variables
if ($limit !== null && $limit > 0) {
    $limitClause = "LIMIT $limit";
    $limitClauseQuadruple = "LIMIT " . $limit * 4;
}

// Filter 98: Build the query
if ($view_mode == "cells") {
    if (!isset($centerLon)) $centerLon = $longitude;
    if (!isset($centerLat)) $centerLat = $latitude;

    $cteCosLatSq = round(pow(max(0.2, cos(deg2rad($centerLat))), 2), 6);

    // Only capped requests need to rank towers before selecting the first batch.
    $cellIndexHint = ($limit === 0 || $bypassBoxCap) ? '' : ' FORCE INDEX (idx_coords)';
    $cellTowerOrder = $limit === 0 ? '' :
        "ORDER BY (POW(AVG(latitude) - ($centerLat), 2) + POW(AVG(longitude) - ($centerLon), 2) * $cteCosLatSq) ASC";

    $prefixedKeys = implode(', ', array_map(fn($k) => "main." . trim($k), explode(',', $keys)));

    $mainWhereFilters = str_replace(
        ['plmn', 'enb', 'cell', 'RAT', 'tac'],
        ['main.plmn', 'main.enb', 'main.cell', 'main.RAT', 'main.tac'],
        $whereFilters
    );
    // This query is two-parter, part 1 grabs all the cells in area A, part 2 grabs all the cells for the matching eNBs that may be just outside the view box.
    $sql_query = "
    WITH selected_enbs AS (
        SELECT plmn, enb, AVG(latitude) AS latitude, AVG(longitude) AS longitude
        FROM $tableName$cellIndexHint
        WHERE $whereFilters$whereFiltersLocation
        GROUP by plmn, enb
        $cellTowerOrder
        $limitClause
    )
    SELECT $prefixedKeys $locationFilter
    FROM $tableName main
    JOIN selected_enbs se ON main.enb = se.enb AND main.plmn = se.plmn
    WHERE $mainWhereFilters
    AND main.latitude <> 0.0 AND main.longitude <> 0.0
    AND main.latitude BETWEEN (se.latitude - 1.5) AND (se.latitude + 1.5)
    AND main.longitude BETWEEN (se.longitude - 1.5) AND (se.longitude + 1.5) ";
} else {
    $zeroCheck = $whereFiltersPolyLocation !== '' ? '' : 'AND poly_latitude <> 0.0 AND poly_longitude <> 0.0 ';
    $sql_query = "SELECT $keys$locationFilter FROM $tableName WHERE $whereFilters $whereFiltersPolyLocation $zeroCheck";
}


// Filter 99: Compare to CM / CMGM data.
if ($view_mode == "cm") {
    $zeroCheckCm = $whereFiltersCmLocation !== '' ? '' : 'AND poly_latitude <> 0.0 AND poly_longitude <> 0.0 ';
    $sql_query = "SELECT $basic_keys,latitude,longitude,cm_tower_type,cm_status FROM $tableName WHERE $whereFilters $whereFiltersCmLocation $zeroCheckCm";
}

// Order by:
$orderByLon = isset($centerLon) ? $centerLon : $longitude;
$orderByLat = isset($centerLat) ? $centerLat : $latitude;
$orderCosLatSq = $orderByLat !== null ? round(pow(max(0.2, cos(deg2rad($orderByLat))), 2), 6) : 1.0;

$sql_query .= match ($view_mode) {
    'cells' => "ORDER BY (POW(main.latitude - ($orderByLat), 2) + POW(main.longitude - ($orderByLon), 2) * $orderCosLatSq) ASC ",
    'enbs'  => "ORDER BY (POW(poly_latitude - ($orderByLat), 2) + POW(poly_longitude - ($orderByLon), 2) * $orderCosLatSq) ASC ",
    'cm'    => $orderByLon !== null && $orderByLat !== null
        ? "ORDER BY (POW(latitude - ($orderByLat), 2) + POW(longitude - ($orderByLon), 2) * $orderCosLatSq) ASC "
        : "ORDER BY plmn, rat, enb ",
};

// Filter 100: Set final limit
$sql_query .= ($view_mode == "cells" && $limit !== 0) ? $limitClauseQuadruple : $limitClause;

if (isset($_GET['showBoundBoxInfo'])) {
    header('Content-Type: text/plain');

    $gridCount = isset($densityGrid) && is_array($densityGrid) ? count($densityGrid) : 'NOT_LOADED';
    $binKey = (isset($centerLat, $centerLon))
        ? ((int) floor($centerLat) . ',' . (int) floor($centerLon))
        : 'N/A';
    $localCount = (isset($densityGrid) && is_array($densityGrid))
        ? ($densityGrid[$binKey] ?? 'MISS')
        : 'N/A';

    // Actual bounds sent to SQL after buildCappedPolygon() clamping
    if (isset($capLatDistance, $capLonDistance, $boundsNELat, $boundsNELon, $boundsSWLat, $boundsSWLon)) {
        $actNELat = min($boundsNELat, $centerLat + $capLatDistance);
        $actNELon = min($boundsNELon, $centerLon + $capLonDistance);
        $actSWLat = max($boundsSWLat, $centerLat - $capLatDistance);
        $actSWLon = max($boundsSWLon, $centerLon - $capLonDistance);
    } else {
        $actNELat = $boundsNELat ?? null;
        $actNELon = $boundsNELon ?? null;
        $actSWLat = $boundsSWLat ?? null;
        $actSWLon = $boundsSWLon ?? null;
    }

    $actLatDiff = ($actNELat !== null && $actSWLat !== null) ? round($actNELat - $actSWLat, 2) : 'N/A';
    $actLonDiff = ($actNELon !== null && $actSWLon !== null) ? round($actNELon - $actSWLon, 2) : 'N/A';
    $capLatShown = isset($capLatDistance) ? round($capLatDistance * 2, 2) : 'NONE';
    $capLonShown = isset($capLonDistance) ? round($capLonDistance * 2, 2) : 'NONE';
    $latClipped  = isset($capLatDistance, $latDiff) && ($capLatDistance * 2 < $latDiff) ? 'YES' : 'NO';
    $lonClipped  = isset($capLonDistance, $lonDiff) && ($capLonDistance * 2 < $lonDiff) ? 'YES' : 'NO';

    echo "/* mode=$view_mode | limit=$limit | bypass=" . var_export($bypassBoxCap, true) . "\n"
       . "   view=" . round($latDiff ?? 0, 2) . "° x " . round($lonDiff ?? 0, 2) . "° (maxDiff=" . round($maxDiff ?? 0, 2) . "°)\n"
       . "   capBox={$capLatShown}° x {$capLonShown}° (clipped lat=$latClipped, lon=$lonClipped)\n"
       . "   actualSize={$actLatDiff}° x {$actLonDiff}°\n"
       . "   viewBounds:   SW(" . round($boundsSWLat ?? 0, 5) . ", " . round($boundsSWLon ?? 0, 5) . ") -> NE(" . round($boundsNELat ?? 0, 5) . ", " . round($boundsNELon ?? 0, 5) . ")\n"
       . "   actualBounds: SW(" . round($actSWLat ?? 0, 5) . ", " . round($actSWLon ?? 0, 5) . ") -> NE(" . round($actNELat ?? 0, 5) . ", " . round($actNELon ?? 0, 5) . ")\n"
       . "   polygon=" . ($searchPolygon ?? 'NONE') . "\n"
       . "   estRows=" . (isset($estimatedRows) ? round($estimatedRows) : 'NULL')
       . " | targetRows=" . (isset($targetRows) ? round($targetRows) : 'NULL')
       . " | shrink=" . (isset($densityShrink) ? round($densityShrink, 4) : 'NULL') . "\n"
       . "   ramp: t=" . (isset($t) ? round($t, 3) : 'NULL')
       . " | baseMult=" . (isset($baseMult) ? round($baseMult, 2) : 'NULL')
       . " | plmnMult=" . (isset($plmnMult) ? round($plmnMult, 2) : 'NULL')
       . " | centerDensity=" . ($centerDensity ?? 'NULL') . "\n"
       . "   baseCap=" . (isset($baseCap) ? round($baseCap, 3) : 'NULL')
       . " | bin=$binKey | localCount=$localCount | gridBins=$gridCount */\n";
    die();
}

// The return
if ($showsql) {
    echo $sql_query;
    die();
}