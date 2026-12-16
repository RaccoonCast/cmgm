<?php
echo '<div id="edit_utilitiy_holder">';
$plmn = 0;
$url_for_poly_map = "https://cmgm.us/poly/Map.php?latitude=$latitude&longitude=$longitude&zoom=16";

$rats = ["LTE", "NR"];
foreach ($rats as $rat) {
$max = ($rat == "LTE") ? 9 : 6;
for ($i = 1; $i <= $max; $i++) {
  if (!empty(${$rat . "_" . $i})) {
    @${$rat . "_enbs"} .= ${$rat . "_" . $i} . ",";
  }
}
}

if (isset($LTE_enbs)) {
  $enb_list_to_use_for_surro = substr($LTE_enbs, 0, -1);
  $surro_rat = "LTE";
  $surro_tac = $region_lte;
  $url_for_poly_map .= "&rat=LTE";
} elseif (isset($NR_enbs))  {
  $enb_list_to_use_for_surro = substr($NR_enbs, 0, -1);
  $surro_rat = "NR";
  $surro_tac = $region_nr;
  $url_for_poly_map .= "&rat=NR";
} else {
  $no_enbs = true;
  $surro_map_url = 
  $url_for_poly_map .= "&rat=LTE";
}

if (isset($no_enbs)) {
  $surro_map_url = "surro://coverage/location?lat=$latitude&lon=$longitude&plmn=$plmn&rat=lte";
} else {
  $surro_map_url = "surro://coverage/sites?ids=$enb_list_to_use_for_surro&tac=$surro_tac&plmn=$plmn&lat=$latitude&lon=$longitude&rat=$surro_rat";
}

// prev/next links for cmgm edit page
echo '<div id="widgets">';
if (!isset($delete) && !isset($_GET['lock_status']) && $padlock == "false") {
if (!isset($new)) $url_for_cmgm = "'https://cmgm.us/$id'";

$url_for_look_around = "https://lookmap.skzk.dev/#c=20/$latitude/$longitude&p=$latitude/$longitude&a=360/34.00";
if (!isset($new)) echo '<a class="widget widget_emote" title="View all info" href="Reader.php?id='.$id.'">🔍</a>';
if (!isset($new)) echo '<a class="widget widget_emote" title="Delete" href="Edit.php?id='.$id.'&delete=false&redirPage='.@$redirPage.'">🗑️</a>';
echo '<a class="widget widget_emote" target="_blank" title="AntennaSearch" href="https://www.antennasearch.com/HTML/search/search.php?address=' . $latitude . ',' . $longitude . '">📡</a>';
echo '<a id="poly_map_link" class="widget widget_emote" target="_blank" title="Poly Map" href="'.$url_for_poly_map.'">🔷</a>';
echo '<a id="surro_link" class="widget widget_emote" title="Surro Desktop" href="'.$surro_map_url.'">🌐</a>';
echo '<a title="Apple Look Around" target="_blank" class="widget widget_emote" href="'.$url_for_look_around.'">🚘</a>';
if (!isset($new)) echo '<a title="Copy CMGM URL" class="widget widget_emote" onclick="copyToClipboard('.$url_for_cmgm.')" href="javascript:;">📋</a>';
if (!isset($new)) {
  if (empty($edit_lock)) {
    echo '<a class="widget widget_emote" title="Lock" href="Edit.php?lock_status=lock&id='.$id.'">🔒</a>';
  } else {
    echo '<a class="widget widget_emote" title="Unlock" href="Edit.php?lock_status=unlock&id='.$id.'">🔓</a>';
  }
}
}
echo '</div>';
if (!isset($new)) { ;
?>
<a class="prevnext_link" href="?id=<?php echo $id-1; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id+1; ?>&next=1">Next</a><span style="font-size: 0.85em;">(1)</span><br>

<a class="prevnext_link" href="?id=<?php echo $id-10; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id+10; ?>&next=1">Next</a><span style="font-size: 0.85em;">(10)</span><br>
<a class="prevnext_link" href="?id=<?php echo $id-100; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id+100; ?>&next=1">Next</a><span style="font-size: 0.85em;">(100)</span><br>
<a class="prevnext_link" href="?id=<?php echo $id-1000; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id+1000; ?>&next=1">Next</a><span style="font-size: 0.85em;">(1000)</span><br>
<div class="oredit" style="margin: 0.2em;">
Or edit
<form style="display:inline" action="Edit.php" autocomplete="off" method="get">
<input type="text" style="width: 155px; height: 36px" value="" placeholder="" name="q" required><input type="submit" class="cmgm-btn" style="height: 36px"><!--<input type="submit" style="height: 36px" name="q" class="cmgm-btn" value="Location Search">-->
</form>
</div>
</div>
<?php } ?> 
<script>
document.addEventListener("DOMContentLoaded", function() {

    const carrierSelect = document.getElementById("carrier");
    const polyMap = document.getElementById("poly_map_link");
    const surroLink = document.getElementById("surro_link");


    if (!carrierSelect) {
        console.error("Carrier dropdown not found.");
        return;
    }

    const plmnMap = {
        "ATT": "310410",
        "Verizon": "311480",
        "T-Mobile": "310260",
        "Sprint": "310120",
        "Dish": "313340"
    };

    function updateLinks() {

        const surro_carrier = carrierSelect.value;
        const plmn = plmnMap[surro_carrier] || "0";

        // Update Poly Map
        if (polyMap) {
            const polyUrl = new URL(polyMap.href);
            polyUrl.searchParams.set("plmn", plmn);
            polyMap.href = polyUrl.toString();

            console.log("Poly Map URL:", polyMap.href);
        } else {
            console.error("Poly Map link not found.");
        }

        // Update Surro Desktop
        if (surroLink) {
            const surroUrl = new URL(surroLink.href);
            surroUrl.searchParams.set("plmn", plmn);
            surroLink.href = surroUrl.toString();

        }

        console.groupEnd();
    }

    // Set initial URLs
    updateLinks();

    // Update whenever carrier changes
    carrierSelect.addEventListener("change", function() {
        updateLinks();
    });

});

</script>