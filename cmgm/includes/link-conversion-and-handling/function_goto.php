<?php
function function_goto($user_data,$goto_page) {
extract($user_data);

if(empty($carrier)) $carrier = null;
if(empty($zip)) $zip = null;
if(empty($city)) $city = null;
if(empty($county)) $county = null;
if(empty($state)) $state = null;
if(empty($address)) $address = null;

if (isset($_GET['goto'])) $goto = @$_GET['goto'];
if (isset($_POST['goto'])) $goto = @$_POST['goto'];
if (isset($_GET['data'])) $data = @$_GET['data'];
if (isset($_POST['data'])) $data = @$_POST['data'];

if ($goto_page == "CellMapper") {
  include_once $_SERVER['DOCUMENT_ROOT'] . "/includes/misc-functions/cm_linkgen.php";
  $var = cellmapperLink($latitude,$longitude,$cm_zoom,$carrier,$cm_netType,$cm_mapType,$cm_groupTowers,$cm_showLabels,$cm_showLowAcc);
  return $var;
}
if ($goto_page == "Cell Map" || $goto_page == "Poly Map") {
  if ("$carrier" == "T-Mobile") $plmn_settings = 310260;
  if ("$carrier" == "Sprint") $plmn_settings = 310120;
  if ("$carrier" == "ATT") $plmn_settings = 310410;
  if ("$carrier" == "Verizon") $plmn_settings = 311480;
  if ("$carrier" == "Dish") $plmn_settings = 313340;
  if (!isset($plmn_settings)) $plmn_settings = 0;
}
if ($goto_page == "Google Maps") return "https://www.google.com/maps/@?api=1&map_action=map&center=$latitude,$longitude&zoom=20&basemap=satellite";
if ($goto_page == "Street View") return "https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=$latitude,$longitude&fov=75";
if ($goto_page == "Look Around") return "https://lookmap.skzk.dev/#c=20/$latitude/$longitude&p=$latitude/$longitude&a=360/34.00";
if ($goto_page == "Maprad") return "https://maprad.io/us/search/coordinates/1000/$latitude,$longitude?source=US&coordStr=$latitude,$longitude&radius=1000";
if ($goto_page == "lart2150") return "https://coverage.lart2150.com/vector/#b=N2500&m=2024-02-02&m2=&lat=$latitude&lng=$longitude&z=18";
if ($goto_page == "OpenCID") return "https://www.opencellid.org/#zoom=20&lat=$latitude&lon=$longitude";
if ($goto_page == "Map") $goto_page_URL = "/map/?";
if ($goto_page == "Form") $goto_page_URL = "/database/Edit.php?new&";
if ($goto_page == "Search") $goto_page_URL = "/database/Search.php?";
if ($goto_page == "Back" OR $goto_page == "Home") $goto_page_URL = "/?";
if ($goto_page == "Permits") $goto_page_URL = "../permits.php?";
if ($goto_page == "Upload") $goto_page_URL = "https://upload.cmgm.us";
if ($goto_page == "Settings") $goto_page_URL = "settings/";
if ($goto_page == "AntennaSearch") return "http://www.antennasearch.com/HTML/search/search.php?address=$latitude,$longitude";
if ($goto_page == "Bird's Eye") return "https://www.bing.com/maps?dir=0&lvl=22&cp=$latitude~$longitude&style=b";
if ($goto_page == "Apple Maps") return "https://maps.apple.com/search?map=satellite&center=$latitude,$longitude&span=0.000900%2C0.000900";
// if ($goto_page == "Cell Map") return "https://cmgm.us/poly/map.php?latitude=$latitude&longitude=$longitude&zoom=16&plmn=$plmn_settings&rat=LTE";
if ($goto_page == "Poly Map") return "https://cmgm.us/poly/Map.php?latitude=$latitude&longitude=$longitude&zoom=16&plmn=$plmn_settings&rat=LTE";

if (!isset($suffix_part_a)) $suffix_part_a = "latitude=$latitude&longitude=$longitude";
if (isset($carrier)) if (!isset($suffix_part_b)) $suffix_part_b = "&carrier=$carrier";
if (!isset($suffix_part_c)) $suffix_part_c = "&address=$address&zip=$zip&city=$city&county=$county&state=$state";

if ($goto_page == "Map") $suffix_part_c = null; // this is for cmgm map, not google maps.
if ($goto_page == "Search") $suffix_part_c = null;
if ($goto_page == "Upload") { $suffix_part_b = null; $suffix_part_c = null; }
if (!isset($suffix_part_b)) $suffix_part_b = null;

return "$goto_page_URL" . "$suffix_part_a" . "$suffix_part_b" . "$suffix_part_c";
}
?>
