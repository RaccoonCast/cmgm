<?php

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Cache-Control: post-check=0, pre-check=0', FALSE);
header('Pragma: no-cache'); 
if (!isset($_GET['new']) && !isset($_GET['pciplus']) && !isset($_POST['new']) && !isset($_GET['loginprompt'])) $allowGuests = "true"; 
$titleOverride = "true";
include "../functions.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script src="https://code.jquery.com/jquery-latest.min.js"></script>
<script src="../js/copyToClipboard.js"></script>
<script src="../js/redir.js"></script>
<script src="../js/checkFormModified.js"></script>
<?php
include '../includes/functions/headhtml.php';
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
if (isset($_GET['pciplus']) || isset($_GET['pullLocation'])) include "includes/edit/getmoreinfo.php";

if (isset($_GET['back'])) $back_num = $_GET['back'];
if (isset($_GET['next'])) $next_num = $_GET['next'];
if (isset($_GET['q'])) $id = $_GET['q'];
if (isset($_POST['q'])) $id = $_POST['q'];
if (isset($_GET['id'])) $id = $_GET['id'];
if (isset($_POST['id'])) $id = $_POST['id'];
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

// Read data from SQL DB
if (isset($id)) include "includes/edit/sql_mgm/read_data.php";

// Not found? Ok... let's try some things.
if ((!isset($status) && !isset($new)) OR isset($_GET['search'])) {
  include "includes/edit/idMissing.php";
  die();
}

// Unlock/Lock
include "includes/edit/lockorunlock.php";
include "includes/edit/delete.php";
if (@$edit_lock != $userID && !empty($edit_lock)) $padlock = "true";
if (@$edit_lock == $userID && !empty($edit_lock)) $padlock = "false";
if (empty($edit_lock)) $padlock = "false";
if ($padlock == "true") echo mysqli_fetch_array(mysqli_query($conn, "SELECT username FROM userID WHERE userID='$userID'"))['username'] . " blocked editing.";
if ($userID == "guest") $padlock = "true";

// Unlock/Lock controls
if ($padlock == "false") if (isset($lock_status)) lockorunlock($id,$lock_status,$redirPage,$conn,$userID);

// Include JS file to require cerain fields to be set.
include "../js/database-edit.js.php";

// SQL Edit Code
if ($padlock == "false" && !isset($newCoordinatesError)) include "includes/edit/sql_mgm/the_edit_code.php";

if (isset($id, $_GET['id'])) { if (@$_GET['id'] == "new") {
  redir("Edit.php?id=$id","0");
} }

// If delete tag is specified
if ($padlock == "false") if (@$delete == "true") delete($id,"true",$redirPage,$conn,$userID);
if ($padlock == "false") if (@$delete == "false") delete($id,"false",$redirPage,$conn,$userID);

// Create links for sv_a/b/c/d, evidence_a/b/c, photo_a/b/c/d/e/f, misc a/b/c
include "includes/edit/file_attach_link_gen.php";

// Identify what's missing and set appr warning
include "includes/edit/identifyMissing.php";

?>
</head>
<body>

<?php
// Redit if sv/ev/ph are specified in URL.
if (isset($_GET['sv'])) redir($sv_a,0);
if (isset($_GET['ev'])) { include_once SITE_ROOT . '/includes/functions/convert-url.php'; redir(convert_url($evidence_a),0); }
if (isset($_GET['ph'])) { include_once SITE_ROOT . '/includes/functions/convert-url.php'; redir(convert_url($photo_a),0); }
// THE FORM
include "includes/edit/the_form.php";
if (!isset($delete) && !isset($_GET['lock_status']) && $padlock == "false") include "includes/edit/widgets.php";
?>
<?php if ($userID == "guest") {?><br><button onclick="redir('<?php echo $domain_with_http;?>/database/Edit.php?loginprompt=true&id=<?php echo $id; ?>',0)">Login</button> <?php } ?>
<script> 
if ( window.history.replaceState ) { window.history.replaceState( null, null, window.location.href );}
<?php if (isset($carrier)) { ?> sessionStorage.setItem('carrier', '<?php echo $carrier ?>'); <?php } ?>
<?php
$enbs = [];
for ($i = 1; $i <= 9; $i++) if (!empty(${"LTE_$i"})) $enbs[] = "L" . ${"LTE_$i"};
for ($i = 1; $i <= 6; $i++) if (!empty(${"NR_$i"})) $enbs[] = "N" . ${"NR_$i"};
if ($enbs) echo "sessionStorage.setItem('enb'," . json_encode(implode(',', $enbs)) . ");";
?>
</script>
<div style="padding-bottom: 70px" class="pre_footer"></div>
<?php include "includes/footer.php"; ?>
</body>
</html>
