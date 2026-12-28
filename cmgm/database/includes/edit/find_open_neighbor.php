<?php
function findOpenNeighborSpot(mysqli $conn, int $fromId, float $lat, float $lon, float $step, bool $inverted = false): array {
    $latSign = $inverted ? -1 : 1;
    $cosLat = max(0.2, cos(deg2rad($lat)));
    $pad = $step * 3.5;
    $linkDistSq = ($step * 1.8) ** 2;   // diagonal is ~1.414 * step, so 1.8 connects the whole set
    $clearanceSq = ($step * 0.6) ** 2;  // how close counts as "already occupied"

    $stmt = $conn->prepare("
        SELECT id, latitude, longitude
        FROM db
        WHERE latitude BETWEEN ? AND ?
          AND longitude BETWEEN ? AND ?
    ");
    $minLat = $lat - $pad;
    $maxLat = $lat + $pad;
    $minLon = $lon - ($pad / $cosLat);
    $maxLon = $lon + ($pad / $cosLat);
    $stmt->bind_param('dddd', $minLat, $maxLat, $minLon, $maxLon);
    $stmt->execute();
    $nearby = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!$nearby) {
        return [$lat + $latSign * $step, $lon + $step];
    }

    // 1. Find the connected cluster starting from the clicked pin
    $cluster = [];
    $queue = [['id' => $fromId, 'latitude' => $lat, 'longitude' => $lon]];
    $visited = [$fromId => true];

    while ($queue) {
        $curr = array_shift($queue);
        $cluster[] = $curr;

        foreach ($nearby as $n) {
            $nid = (int) $n['id'];
            if (isset($visited[$nid])) continue;

            $dLat = (float) $curr['latitude'] - (float) $n['latitude'];
            $dLon = ((float) $curr['longitude'] - (float) $n['longitude']) * $cosLat;
            if (($dLat * $dLat + $dLon * $dLon) <= $linkDistSq) {
                $visited[$nid] = true;
                $queue[] = $n;
            }
        }
    }

    // 2. Pick the anchor (lowest id in the cluster = original root pin X)
    usort($cluster, fn($a, $b) => (int) $a['id'] <=> (int) $b['id']);
    $anchorLat = (float) $cluster[0]['latitude'];
    $anchorLon = (float) $cluster[0]['longitude'];

    // 3. Test open slots around the anchor instead of the clicked pin
    $candidates = [
        [$anchorLat + $latSign * $step, $anchorLon + $step], // NE of X
        [$anchorLat + $latSign * $step, $anchorLon - $step], // NW of X
        [$anchorLat + $latSign * $step, $anchorLon],         // N of X
        [$anchorLat,                    $anchorLon + $step], // E of X (fallback)
        [$anchorLat,                    $anchorLon - $step], // W of X (fallback)
    ];

    foreach ($candidates as [$cLat, $cLon]) {
        $blocked = false;
        foreach ($cluster as $n) {
            $dLat = $cLat - (float) $n['latitude'];
            $dLon = ($cLon - (float) $n['longitude']) * $cosLat;
            if (($dLat * $dLat + $dLon * $dLon) < $clearanceSq) {
                $blocked = true;
                break;
            }
        }
        if (!$blocked) {
            return [$cLat, $cLon];
        }
    }

    return $candidates[0];
}
?>