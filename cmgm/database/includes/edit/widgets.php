<?php
echo '<div id="edit_utilitiy_holder">';
echo '<div id="widgets">';

if (!isset($delete) && !isset($_GET['lock_status']) && $padlock == "false") {

    if (!isset($new)) {
        echo '<a title="Create a new record nearby" class="widget widget_emote" href="' . $new_record_url . '">➕</a>';
        echo '<a class="widget widget_emote" title="View all info" href="' . $reader_url . '">🔍</a>';
        echo '<a class="widget widget_emote" title="Delete" href="' . $delete_url . '">🗑️</a>';
    }

    echo '<a class="widget widget_emote" target="_blank" title="AntennaSearch" href="' . $antenna_search_url . '">📡</a>';
    echo '<a id="poly_map_link" class="widget widget_emote" target="_blank" title="Poly Map" href="' . $poly_map . '">🔷</a>';
    echo '<a id="surro_link" class="widget widget_emote" title="Surro Desktop" href="' . $url_for_surro . '">🌐</a>';
    echo '<a title="Apple Look Around" target="_blank" class="widget widget_emote" href="' . $url_for_look_around . '">🚘</a>';

    if (!isset($new)) {
        echo '<a title="Copy CMGM URL" class="widget widget_emote" onclick="copyToClipboard(' . $url_for_cmgm . ')" href="javascript:;">📋</a>';
        if (empty($edit_lock)) {
            echo '<a class="widget widget_emote" title="Lock" href="' . $lock_url . '">🔒</a>';
        } else {
            echo '<a class="widget widget_emote" title="Unlock" href="' . $unlock_url . '">🔓</a>';
        }
    }
}

echo '</div>';
if (!isset($new)) {
?>
<a <?=!$warned&&!$isMobile?'style="margin-top:62px;"':''?> class="prevnext_link" href="?id=<?php echo $id - 1; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id + 1; ?>&next=1">Next</a><span style="font-size: 0.85em;">(1)</span><br>

<a class="prevnext_link" href="?id=<?php echo $id - 10; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id + 10; ?>&next=1">Next</a><span style="font-size: 0.85em;">(10)</span><br>
<a class="prevnext_link" href="?id=<?php echo $id - 100; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id + 100; ?>&next=1">Next</a><span style="font-size: 0.85em;">(100)</span><br>
<a class="prevnext_link" href="?id=<?php echo $id - 1000; ?>&back=1">Prev</a>
<a class="prevnext_link" href="?id=<?php echo $id + 1000; ?>&next=1">Next</a><span style="font-size: 0.85em;">(1000)</span><br>
<div class="oredit" style="margin: 0.2em;">
Or edit
<form style="display:inline" action="Edit.php" autocomplete="off" method="get">
<input type="text" style="width: 155px; height: 36px" value="" placeholder="" name="q" required><input type="submit" class="cmgm-btn" style="height: 36px" value="Submit">
</form>
</div>
</div>
<?php } ?>
<script>
window.updateSurroZoom = function(zoom) {
    const surroLink = document.getElementById("surro_link");

    if (surroLink) {
        const surroUrl = new URL(surroLink.href);
        surroUrl.searchParams.set("z", zoom);
        surroLink.href = surroUrl.toString();
    }
};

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

        if (polyMap) {
            const polyUrl = new URL(polyMap.href);
            polyUrl.searchParams.set("plmn", plmn);
            polyMap.href = polyUrl.toString();
        }

        if (surroLink) {
            const surroUrl = new URL(surroLink.href);
            surroUrl.searchParams.set("plmn", plmn);
            surroLink.href = surroUrl.toString();
        }
    }

    updateLinks();

    carrierSelect.addEventListener("change", updateLinks);

    const mapIframe = document.getElementById("map");

    if (mapIframe) {
        mapIframe.addEventListener("load", function() {
            if (typeof mapIframe.contentWindow.getMapZoom === "function") {
                window.updateSurroZoom(mapIframe.contentWindow.getMapZoom());
            }
        });
    }

});
</script>