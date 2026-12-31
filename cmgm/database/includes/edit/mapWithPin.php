<?php
$lat = $latitude;
$long = $longitude;
$zoom = $isMobile ? "17" : "18";
$height = $isMobile ? "350" : "540";
$limit = $isMobile ? $map_edit_mobile_pin_limit : $map_edit_pin_limit;
$existingPolySrc = $existingPolySrc ?? null;
?>

<iframe
    id="map"
    <?php if ($existingPolySrc !== null): ?>src="<?php echo htmlspecialchars($existingPolySrc, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>
    width="100%"
    height="<?php echo htmlspecialchars((string)$height, ENT_QUOTES, 'UTF-8'); ?>"
    style="float: right; border: none; display: inline-block;">
</iframe>

<?php if ($existingPolySrc === null): ?>
<script>
(() => {
    const plmn = <?php echo json_encode($polyPlmn ?? null); ?>;
    const cellList = <?php echo json_encode($polyCellList ?? null); ?>;
    const eNB = <?php echo json_encode((int)($cfgEnb ?? 0)); ?>;
    const TAC = <?php echo json_encode((int)($cfgTac ?? 0)); ?>;
    const lat = <?php echo json_encode((string)$lat); ?>;
    const lng = <?php echo json_encode((string)$long); ?>;
    const zoom = <?php echo json_encode((string)$zoom); ?>;
    const limit = <?php echo json_encode((string)$limit); ?>;

    function buildUrl(base, params = {}) {
        const url = new URL(base, window.location.origin);
        for (const [k, v] of Object.entries(params)) {
            if (v !== undefined && v !== null) url.searchParams.set(k, v);
        }
        return url.pathname + url.search;
    }

    const fallbackParams = {
        latitude: lat,
        longitude: lng,
        marker_latitude: lat,
        marker_longitude: lng,
        zoom,
        limit,
        pin_style: 'carrier',
        hideui: 'true'
    };

    async function initMap() {
        const iframe = document.getElementById('map');
        if (!iframe) return;

        if (!plmn || !cellList || !eNB) {
            iframe.src = buildUrl('/map/', fallbackParams);
            return;
        }

        let finalUrl = buildUrl('/map/', { ...fallbackParams, showPolyLink: '' });
        const res = await (window.__polyPromise ?? Promise.resolve(null));
        if (res?.URL) {
            finalUrl = buildUrl(res.URL, {
                marker_latitude: lat,
                marker_longitude: lng,
                limit,
                pin_style: 'carrier',
                showPolyLink: '',
                hideui: 'true',
                cachebuster: Date.now()
            });
        }

        iframe.addEventListener('load', () => {
            const btn = iframe.contentDocument?.querySelector('#openPolyButton');
            if (!btn) return;
            btn.onclick = (e) => {
                e.preventDefault();
                window.open(buildUrl('/poly/', {
                    plmn_1: plmn,
                    rat_1: 'LTE',
                    eNB_1: eNB,
                    tac_1: TAC,
                    cellList_1: cellList.join(','),
                    cachebuster: Date.now()
                }), '_blank');
            };
        });

        iframe.src = finalUrl;
    }

    initMap();
})();
</script>
<?php endif; ?>