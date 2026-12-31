<?php
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Cache-Control: post-check=0, pre-check=0', FALSE);
header('Pragma: no-cache');
if (!isset($_GET['new']) && !isset($_GET['pciplus']) && !isset($_POST['new']) && !isset($_GET['loginprompt'])) $allowGuests = "true";
$titleOverride = "true";
include "../functions.php";

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
if (isset($_GET['pciplus']) || isset($_GET['pullLocation'])) include "includes/edit/getmoreinfo.php";

if (isset($_GET['back'])) $back_num = $_GET['back'];
if (isset($_GET['next'])) $next_num = $_GET['next'];
if (isset($_GET['q']) && is_numeric($_GET['q'])) $id = $_GET['q'];
if (isset($_POST['q']) && is_numeric($_POST['q'])) $id = $_POST['q'];
if (isset($_GET['id']) && is_numeric($_GET['id'])) $id = $_GET['id'];
if (isset($_POST['id']) && is_numeric($_POST['id'])) $id = $_POST['id'];
if (isset($_GET['redirPage'])) $redirPage = $_GET['redirPage'];
if (isset($_POST['redirPage'])) $redirPage = $_POST['redirPage'];
if (!isset($redirPage)) $redirPage = "Edit";
if (isset($_GET['delete'])) $delete = $_GET['delete'];
if (isset($_POST['delete'])) $delete = $_POST['delete'];
if (isset($_GET['lock_status']))  $lock_status = $_GET['lock_status'];
if (isset($_POST['lock_status'])) $lock_status = $_POST['lock_status'];
if (isset($_GET['new']) OR isset($_GET['pciplus']) OR isset($_POST['new'])) $new = "true";

// If $POST_NEW is set, grab a new ID wherever an ID is available.
if (isset($_POST['new'])) {
  require_once __DIR__ . '/includes/edit/parse_new_coordinates.php';
  $newCoordinates = parseNewCoordinates($_POST['latitude'] ?? '', $_POST['longitude'] ?? '');
  if ($newCoordinates === null) {
    $newCoordinatesError = true;
    unset($id, $latitude, $longitude);
  } else {
    [$latitude, $longitude] = $newCoordinates;
    $_POST['latitude'] = $latitude;
    $_POST['longitude'] = $longitude;
    $id = mysqli_fetch_array(mysqli_query($conn, "SELECT t1.id + 1 FROM db t1 WHERE NOT EXISTS (SELECT id FROM db t2 WHERE t2.id = t1.id + 1) LIMIT 1"))['t1.id + 1'];
    include "includes/edit/create_new.php";
  }
}

// If creating a record off another one, find ideal location and create it there.
if (isset($_GET['new'], $_GET['from']) && !isset($_POST['new'])) {
    require_once __DIR__ . '/includes/edit/carryover_from_record.php';
}

// Read data from SQL DB
if (isset($id)) include "includes/edit/sql_mgm/read_data.php";

// Not found? Ok... let's try some things BEFORE headhtml.php runs.
$showIdMissing = false;
$idMissingOutput = '';
if ((!isset($status) && !isset($new)) OR isset($_GET['search'])) {
    ob_start();
    include "includes/edit/idMissing.php";
    $idMissingOutput = ob_get_clean();

    if (isset($autoMatchedId)) {
        unset($filename_for_css); // let headhtml.php load styles/Edit/* instead of styles/DB/*
    } else {
        $showIdMissing = true;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- <script src="https://code.jquery.com/jquery-latest.min.js" defer></script> -->
<script src="../js/copyToClipboard.js" defer></script>
<script src="../js/redir.js" defer></script>
<script src="../js/checkFormModified.js" defer></script>
<link rel="preload" href="/js/leaflet.js" as="script"> <!-- Preload Leaflet for Map with pin -->
<link rel="preload" href="/js/leaflet.css" as="style"> <!-- Preload Leaflet for Map with pin -->
<link rel="preconnect" href="https://a.tile.openstreetmap.org">
<link rel="preconnect" href="https://b.tile.openstreetmap.org">
<link rel="preconnect" href="https://c.tile.openstreetmap.org">
<?php
include '../includes/functions/headhtml.php';

// If idMissing did not auto-match a single record, output its buffered HTML and stop.
if ($showIdMissing) {
    echo "</head>\n<body>\n";
    echo $idMissingOutput;
    echo "\n</body>\n</html>";
    die();
}

// Unlock/Lock
include "includes/edit/lockorunlock.php";
include "includes/edit/delete.php";
if (@$edit_lock != $userID && !empty($edit_lock)) $padlock = "true";
if (@$edit_lock == $userID && !empty($edit_lock)) $padlock = "false";
if (empty($edit_lock)) $padlock = "false";

if ($padlock == "true" && $userID !== "guest") $blockedEditingMessage = mysqli_fetch_array(mysqli_query($conn, "SELECT username FROM userID WHERE userID='$edit_userid'"))['username'] . " blocked editing.";
if ($userID == "guest") $padlock = "true";

// Unlock/Lock controls
if ($padlock == "false" && isset($lock_status)) lockorunlock($id, $lock_status, $redirPage, $conn, $userID);

// SQL Edit Code (re-includes read_data.php on successful update)
if ($padlock == "false" && !isset($newCoordinatesError)) include "includes/edit/sql_mgm/the_edit_code.php";

// Redirect newly created records before running prefetch_poly.php
if (isset($id, $_GET['id']) && @$_GET['id'] == "new") {
    redir("Edit.php?id=$id", "0");
}

// Record found and any POST edit saved — prefetch the poly with updated values
include "includes/edit/prefetch_poly.php";

// If delete tag is specified
if ($padlock == "false" && @$delete == "true") delete($id, "true", $redirPage, $conn, $userID);
if ($padlock == "false" && @$delete == "false") delete($id, "false", $redirPage, $conn, $userID);

// Create links for sv_a/b/c/d, evidence_a/b/c, photo_a/b/c/d/e/f, misc a/b/c
include "includes/edit/file_attach_link_gen.php";

// Identify what's missing and set appr warning
include "includes/edit/identifyMissing.php";
?>
</head>
<body>
<?php
if (isset($blockedEditingMessage)) echo $blockedEditingMessage;
// Redit if sv/ev/ph are specified in URL.
include "$SITE_ROOT/includes/misc-functions/cm_linkgen.php";
include "includes/widgets.php";
if (@$carrier == "Unknown") { $cm_carrier = @$default_carrier; } else { $cm_carrier = @$carrier; }
if (!empty($latitude) && !empty($longitude)) $cellmapper_link_lte = cellmapperLink($latitude,$longitude,$cm_zoom,$cm_carrier,"LTE",$cm_mapType,$cm_groupTowers,$cm_showLabels,$cm_showLowAcc,@$LTE_1,@$region_lte);
if (!empty($latitude) && !empty($longitude)) $cellmapper_link_nr = cellmapperLink($latitude,$longitude,$cm_zoom,$cm_carrier,"NR",$cm_mapType,$cm_groupTowers,$cm_showLabels,$cm_showLowAcc,@$NR_1,@$region_nr);

if (isset($_GET['sv'])) redir($sv_a,0);
if (isset($_GET['ev'])) { include_once SITE_ROOT . '/includes/functions/convert-url.php'; redir(convert_url($evidence_a),0); }
if (isset($_GET['cm'])) { redir($cellmapper_link_lte,0); }
if (isset($_GET['ph'])) { include_once SITE_ROOT . '/includes/functions/convert-url.php'; redir(convert_url($photo_a),0); }
if (isset($_GET['surro'])) {
    echo '<script>
        window.open(' . json_encode($url_for_surro) . ', "_blank");

        const url = new URL(window.location.href);
        url.searchParams.delete("surro");
        window.history.replaceState({}, "", url);
    </script>';
}
// THE FORM
include "includes/edit/the_form.php";

// Include JS file to require cerain fields to be set.
include "../js/database-edit.js.php";

if (!isset($delete) && !isset($_GET['lock_status']) && $padlock == "false") include "includes/edit/widgets.php";
?>
<?php if ($userID == "guest") {?><br><button onclick="redir('<?php echo $domain_with_http;?>/database/Edit.php?loginprompt=true&id=<?php echo $id; ?>',0)">Login</button> <?php } ?>
<script>
if ( window.history.replaceState ) {
  <?php if (isset($autoMatchedId)): ?>
  window.history.replaceState( null, null, "Edit.php?id=<?php echo (int) $autoMatchedId; ?>" );
  <?php else: ?>
  window.history.replaceState( null, null, window.location.href );
  <?php endif; ?>
}
<?php if (isset($carrier)) { ?> sessionStorage.setItem('carrier', '<?php echo $carrier ?>'); <?php } ?>
<?php
$enbs = [];
for ($i = 1; $i <= 9; $i++) if (!empty(${"LTE_$i"})) $enbs[] = "L" . ${"LTE_$i"};
for ($i = 1; $i <= 6; $i++) if (!empty(${"NR_$i"})) $enbs[] = "N" . ${"NR_$i"};
if ($enbs) {
    echo "sessionStorage.setItem('enb', " . json_encode(implode(',', $enbs)) . ");\n";
} else {
    echo "sessionStorage.removeItem('enb');\n";
}
?>
</script>
<?php include "includes/footer.php"; ?>
</body>
</html>