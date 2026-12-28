<?php
// Set parameters for mobile and desktop view
$lat = $latitude;
$long = $longitude;
$zoom = $isMobileView ? "17" : "18";
$width = "100%";
$height = $isMobile ? "350" : "540";
$limit = $isMobile ? $map_edit_mobile_pin_limit : $map_edit_pin_limit;
$carrier = $carrier ?? "Unknown";
$eNB = $LTE_1 ?? 0;
$region_lte = $region_lte ?? 0;
$sector_configuration = $sector_configuration ?? "3-sector";
$split_sector = $split_sector ?? "false";
?>

<iframe
    id="map"
    width="<?php echo htmlspecialchars((string)$width, ENT_QUOTES, 'UTF-8'); ?>"
    height="<?php echo htmlspecialchars((string)$height, ENT_QUOTES, 'UTF-8'); ?>"
    style="float: right; border: none; display: inline-block;">
</iframe>

<script>
(() => {
    const carrier = <?php echo json_encode($carrier); ?>;
    const sector_configuration = <?php echo json_encode($sector_configuration); ?>;
    const split_sector = <?php echo json_encode($split_sector); ?>;
    const eNB = <?php echo json_encode((string)$eNB); ?>;
    const TAC = <?php echo json_encode((string)$region_lte); ?>;
    const lat = <?php echo json_encode((string)$lat); ?>;
    const lng = <?php echo json_encode((string)$long); ?>;
    const zoom = <?php echo json_encode((string)$zoom); ?>;
    const limit = <?php echo json_encode((string)$limit); ?>;

    function buildUrl(base, params = {}) {
        const url = new URL(base, window.location.origin);
        for (const [k, v] of Object.entries(params)) {
            if (v !== undefined && v !== null) {
                url.searchParams.set(k, v);
            }
        }
        return url.pathname + url.search;
    }

    function getCarrierCellList() {
        if (carrier === 'ATT') {
            if (split_sector === 'true') return [310410, [8, 9, 10, 11, 12, 13, 15, 16, 17, 18, 19, 20]];
            if (sector_configuration.startsWith('4')) return [310410, [8, 9, 10, 11, 15, 16, 17, 18]];
            if (sector_configuration.startsWith('2')) return [310410, [8, 9, 15, 16]];
            return [310410, [8, 9, 10, 15, 16, 17]];
        }
        if (carrier === 'T-Mobile') {
            const cells = sector_configuration.startsWith('4') ? [1, 2, 3, 4]
                        : sector_configuration.startsWith('2') ? [1, 2]
                        : [1, 2, 3];
            if (sector_configuration.includes('+')) cells.push(10, 12);
            return [310260, cells];
        }
        if (carrier === 'Verizon') {
            if (sector_configuration.startsWith('4')) return [311480, [1, 2, 3, 4]];
            if (sector_configuration.startsWith('2')) return [311480, [1, 2]];
            return [311480, [1, 2, 3]];
        }
        return null;
    }

	function getExistingPoly() {
	    for (const el of document.getElementsByClassName('extra_cw')) {
	        const val = el.value.trim();
	        if (val.startsWith('https://cmgm.us/poly/')) return val;
	    }
	    return null;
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

        // 1. Existing poly link from .extra_cw inputs
        const existingPoly = getExistingPoly();
        if (existingPoly) {
            iframe.src = buildUrl(existingPoly, {
                hidePolyForm: '',
                marker_latitude: lat,
                marker_longitude: lng,
                cachebuster: Date.now()
            });
            return;
        }

        // 2. Fall back immediately if carrier or eNB isn't usable
        const carrierCellList = getCarrierCellList();
        if (!carrierCellList || eNB === '0') {
            iframe.src = buildUrl('/map/', fallbackParams);
            return;
        }

        const [plmn, cellList] = carrierCellList;
        const postData = new FormData();
        postData.append('eNB', eNB);
        postData.append('tac', TAC);
        postData.append('plmn', plmn);
        postData.append('rat', 'LTE');
        postData.append('cellListDepri', cellList.join(','));

        // 3. Request generated poly URL with a 4s timeout fallback
        let finalUrl = buildUrl('/map/', { ...fallbackParams, showPolyLink: '' });
        try {
            const req = await fetch('/poly/web.php', {
                method: 'POST',
                body: postData,
                signal: AbortSignal.timeout(4000)
            });
            const res = await req.json();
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
        } catch (err) {
            console.warn('Poly fetch failed or timed out, using fallback map:', err);
        }

        iframe.addEventListener('load', () => {
            const btn = iframe.contentDocument?.querySelector('#openPolyButton');
            if (!btn) return;
            btn.onclick = () => {
                const polyUrl = buildUrl('/poly/', {
                    plmn_1: plmn,
                    rat_1: 'LTE',
                    eNB_1: eNB,
                    tac_1: TAC,
                    cellList_1: cellList.join(','),
                    cachebuster: Date.now()
                });
                window.open(polyUrl, '_blank');
            };
        }, { once: true });

        iframe.src = finalUrl;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMap);
    } else {
        initMap();
    }
})();
</script>