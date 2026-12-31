<?php
include "../includes/functions/tower_types.php";

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 75;
$latitude_for_search  = (float) (!empty($latitude)  ? $latitude  : $default_latitude);
$longitude_for_search = (float) (!empty($longitude) ? $longitude : $default_longitude);

$isEdit = basename($_SERVER['SCRIPT_NAME']) === 'Edit.php';
$useRadiusSearch = $isEdit && empty($_GET['notes_like']) && empty(trim((string) @$db_vars));

$pt = "ST_SRID(POINT($longitude_for_search, $latitude_for_search), 4326)";
$where = "1=1";

if ($useRadiusSearch) {
    $r    = 1.0;
    $dLat = $r / 69.0;
    $dLng = $r / (69.172 * cos(deg2rad($latitude_for_search)));
    $wkt  = sprintf('POLYGON((%F %F,%F %F,%F %F,%F %F,%F %F))',
        $longitude_for_search - $dLng, $latitude_for_search - $dLat,
        $longitude_for_search + $dLng, $latitude_for_search - $dLat,
        $longitude_for_search + $dLng, $latitude_for_search + $dLat,
        $longitude_for_search - $dLng, $latitude_for_search + $dLat,
        $longitude_for_search - $dLng, $latitude_for_search - $dLat
    );
    $where .= " AND MBRContains(ST_GeomFromText('$wkt', 4326, 'axis-order=long-lat'), coords)
                AND ST_Distance_Sphere(coords, $pt) <= " . ($r * 1609.344);
} else {
    $where .= " " . @$db_vars . " " . @$locsearch;
}

$sql = "SELECT DISTINCT id, LTE_1, NR_1, carrier, latitude, longitude, address, city, state, zip, notes, evidence_a, cellsite_type, old_cellsite_type, region_lte, region_nr,
               ST_Distance_Sphere(coords, $pt) / 1609.344 AS DISTANCE
        FROM db
        WHERE $where
        ORDER BY DISTANCE
        LIMIT $limit";

$result = mysqli_query($conn, $sql);
if (!$result) {
    echo '<h4 style="padding-left: 1.2em">Query failed.</h4>';
    return;
}

$rows = $result->fetch_all(MYSQLI_ASSOC);

// 0 results
if (count($rows) === 0) {
    echo '<h4 style="padding-left: 1.2em">No results found, <a href="javascript:history.back()">go back</a>';
    if (isset($latitude, $longitude)) {
        echo ' or <a href="https://cmgm.us/database/Edit.php?new&pullLocation&latitude=' . $latitude . '&longitude=' . $longitude . '">create new</a>';
    }
    echo '.</h4>';
    return;
}

// Single-match handling & radius bucketing
$hasHiddenMore = false;
$beyond_666    = [];

if ($isEdit) {
    $within_333 = [];
    $within_666 = [];

    foreach ($rows as $row) {
        $d = (float) $row['DISTANCE'];
        if ($d <= 0.333) {
            $within_333[] = $row;
            $within_666[] = $row;
        } elseif ($d <= 0.666) {
            $within_666[] = $row;
        } else {
            $beyond_666[] = $row;
        }
    }

    // Only one site w/in 0.33 || no sites w/in 0.33 and only one w/in 0.66 || only one site overall
    if (count($within_333) === 1 || (empty($within_333) && count($within_666) === 1) || count($rows) === 1) {
        $id = (int) $rows[0]['id'];
        $autoMatchedId = $id;
        include "includes/edit/sql_mgm/read_data.php";
        return;
    }

    $hasHiddenMore = (count($within_666) > 0 && count($beyond_666) > 0);
} elseif (count($rows) === 1) {
    redir("Edit.php?id=" . $rows[0]['id'], "0");
    return;
}

// Shared table view
include_once $SITE_ROOT . "/includes/link-conversion-and-handling/function_goto.php";
include_once $SITE_ROOT . "/includes/misc-functions/cm_linkgen.php";
?>
<table border="1">
<thead>
<tr>
  <th class="btn-holder-edit">Edit</th>
  <th class="enb">eNB</th>
  <th class="carrier">Carrier</th>
  <th class="address">Address</th>
  <th class="cellsite_type">Cellsite Type</th>
  <th class="notes">Notes</th>
  <th class="link">Link</th>
  <th class="btn-holder-evidence">Evidence</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $row):
    $id                = $row['id'];
    $LTE_1             = $row['LTE_1'];
    $NR_1              = $row['NR_1'];
    $carrier           = $row['carrier'];
    $latitude          = $row['latitude'];
    $longitude         = $row['longitude'];
    $address           = $row['address'];
    $city              = $row['city'];
    $state             = $row['state'];
    $zip               = $row['zip'];
    $notes             = $row['notes'];
    $evidence_a        = $row['evidence_a'];
    $cellsite_type     = $row['cellsite_type'];
    $old_cellsite_type = $row['old_cellsite_type'];
    $region_lte        = $row['region_lte'];
    $region_nr         = $row['region_nr'];

    $isExtra = $isEdit && $hasHiddenMore && ((float) $row['DISTANCE'] > 0.666);

    if ($cellsite_type === "") {
        $cellsite_type_normalized = "<i>" . ucfirst($old_cellsite_type) . "</i>";
    } else {
        $category = ucfirst(explode('_', $cellsite_type)[0]);
        $cellsite_type_normalized = $options[$category][$cellsite_type];
    }

    $enb_id = !empty($LTE_1) ? $LTE_1 : $NR_1;
    if (!empty($region_lte)) {
        $tac_id = $region_lte;
        $tac = 'LTE';
    } else {
        $tac_id = $region_nr;
        $tac = 'NR';
    }

    $user_data     = ['latitude' => $latitude, 'longitude' => $longitude];
    $gmlink        = function_goto($user_data, "Google Maps");
    $cmlink        = cellmapperLink($latitude, $longitude, $cm_zoom, $carrier, $tac, $cm_mapType, $cm_groupTowers, $cm_showLabels, $cm_showLowAcc, $enb_id, $tac_id);
    $carrier_label = ($carrier === "ATT") ? "AT&amp;T" : $carrier;
?>
<tr<?= $isExtra ? ' class="extra-row" style="display:none"' : '' ?>>
  <td><input type="button" class="w-100 btn-edit" onclick="redir('Edit.php?id=<?php echo $id; ?>','0')" value="Edit"></td>
  <td class="lte" id="<?php echo $id; ?>"><a href="<?php echo $cmlink; ?>"><?php echo $enb_id; ?></a></td>
  <td class="carrier"><?php echo $carrier_label; ?></td>
  <td class="address"><div class="addr-box"><a href="<?php echo $gmlink; ?>"><?php echo $address; ?> <br><?php echo $city . ', ' . $state . ' ' . $zip; ?></a></div></td>
  <td title="<?php echo $cellsite_type; ?>" class="cellsite_type"><?php echo $cellsite_type_normalized; ?></td>
  <td class="notes"><?php echo $notes; ?></td>
  <td class="link"><a href="Edit.php?id=<?php echo $id; ?>">#<?php echo str_pad($id, 4, '0', STR_PAD_LEFT); ?></a></td>
  <td>
  <?php if (!empty($evidence_a)): ?>
    <div class="btn-group">
    <?php if (preg_match('/^(?:image|canon|misc|photo)/', $evidence_a)): ?>
      <input type="button" onclick="copyToClipboard('<?php echo $domain_with_http . "/database/" . $evidence_a; ?>')" class="btn-evidence" value="Copy">
      <input type="button" class="btn-evidence" onclick="redir('https://files.cmgm.us/<?php echo $evidence_a; ?>','0')" value="View">
    <?php else: ?>
      <input type="button" onclick="copyToClipboard('<?php echo $evidence_a; ?>')" class="btn-evidence" value="Copy">
      <input type="button" class="btn-evidence" onclick="redir('<?php echo $evidence_a; ?>','0')" value="View">
    <?php endif; ?>
    </div>
  <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php if ($isEdit && $hasHiddenMore): ?>
<button type="button" id="showMoreBtn" onclick="document.querySelectorAll('tr.extra-row').forEach(r => r.style.display = ''); this.remove();">
  Show more (<?php echo count($beyond_666); ?>)
</button>
<?php endif; ?>

<?php
if (count($rows) > 40) {
    echo "<br>";
}
?>