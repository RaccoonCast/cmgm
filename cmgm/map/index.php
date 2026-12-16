<?php
$allowGuests = true;
include __DIR__ . '/../functions.php';
require_once __DIR__ . '/../includes/functions/mapControlIcons.php';

$zoom = isset($_GET['zoom']) && is_numeric($_GET['zoom']) ? (float) $_GET['zoom'] : 14;
$latitude = isset($_GET['latitude']) && is_numeric($_GET['latitude']) ? (float) $_GET['latitude'] : (float) $default_latitude;
$longitude = isset($_GET['longitude']) && is_numeric($_GET['longitude']) ? (float) $_GET['longitude'] : (float) $default_longitude;
$limit = isset($_GET['limit']) && is_numeric($_GET['limit'])
  ? max(1, min(5000, (int) $_GET['limit']))
  : (int) (isMobile() ? $map_map_mobile_pin_limit : $map_map_pin_limit);
$viewport_batch_size = isset($_GET['limit']) && is_numeric($_GET['limit'])
  ? max(1, min(25000, (int) $_GET['limit']))
  : (isMobile() ? 250 : 400);
$pin_size = isset($_GET['pin_size']) && is_numeric($_GET['pin_size'])
  ? max(8, min(80, (int) $_GET['pin_size']))
  : 20;

$polyLinkUrl = '#';
if (isset($_GET['showPolyLink']) && strlen($_GET['showPolyLink']) > 1) {
  $decodedPolyLink = base64_decode($_GET['showPolyLink'], true);
  if ($decodedPolyLink !== false) {
    $polyLinkUrl = preg_replace('/&hidePolyForm.*$/', '', $decodedPolyLink);
  }
}

$footerThemes = [
  'black' => ['border' => '#2D2C2C', 'background' => '#111111'],
  'original' => ['border' => '#a6a6a4', 'background' => '#dededc'],
  'pink' => ['border' => '#c400c9', 'background' => '#f986fc'],
  'win32' => ['border' => '#868686', 'background' => '#bab8b8']
];
$footerTheme = $footerThemes[$theme] ?? $footerThemes['black'];
$showMapFilterUi = !isset($_GET['hideui']) || $_GET['hideui'] !== 'true';
$titleOverride = "true";
$filename_for_css = 'Map';
?>
<!doctype html>
<html lang="en">
<head>
  <title>CMGM - Map</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <link rel="stylesheet" href="/styles/mapControlSpinner.css">
  <script src="/js/mapControlSpinner.js"></script>
  <?php include __DIR__ . '/../includes/functions/headhtml.php'; ?>
  <?php if ($showMapFilterUi): ?>
    <?php include __DIR__ . '/../includes/forms/db-filter-styles.php'; ?>
  <?php endif; ?>
  <!-- Keep the Leaflet height chain local to this page. External theme CSS may be cached independently. -->
  <style>
    html, body, #map, #mapid { width: 100%; height: 100%; }
    html, body { margin: 0; }
    footer {
      border-top: 2px solid <?= htmlspecialchars($footerTheme['border'], ENT_QUOTES) ?>;
      background-color: <?= htmlspecialchars($footerTheme['background'], ENT_QUOTES) ?>;
    }
    .leaflet-added-button { margin-top: 5px !important; }
    /* Override the retired WIP offset even when an older map stylesheet is cached. */
    #polyMapButton { top: auto !important; }
    .leaflet-control a,
    .leaflet-control a:visited,
    .leaflet-control a:hover,
    .leaflet-control a:active {
      color: var(--accent-color) !important;
      text-decoration: none !important;
      filter: saturate(60%);
    }
    #footerContainer footer { z-index: 1000; }
  </style>
  <?php if (isset($_GET['hideui']) && !isset($_GET['marker_latitude'])): ?>
    <style>@media (min-width:1151px) and (max-width:1190px),(max-width:1010px){.leaflet-top{top:80px!important}}</style>
  <?php endif; ?>
</head>
<body class="body">
  <?php if ($showMapFilterUi) include __DIR__ . '/../includes/forms/db-filter.php'; ?>
  <div id="map">
    <div id="mapid"></div>
    <div class="dropdown-content" id="polyInfoButton_content"></div>
  </div>

  <script>
    const mapFilterPersistenceEnabled = <?= $showMapFilterUi ? 'true' : 'false' ?>;
    const mapFilterStorageKey = 'cmgm-map-filter-state-v1';
    const mapContextParameters = new Set([
      'latitude', 'longitude', 'zoom', 'polygon', 'polygonlabels', 'skipPolyZoom',
      'marker_latitude', 'marker_longitude', 'showPolyLink', 'hidePolyForm', 'hideui',
      'title', 'back', 'next', 'q', 'cachebuster', 'useCoordCenter'
    ]);

    function persistMapFilterState(parameters) {
      if (!mapFilterPersistenceEnabled) return;
      const stored = {};
      for (const [key, value] of parameters) {
        if (!mapContextParameters.has(key)) stored[key] = value;
      }
      try { sessionStorage.setItem(mapFilterStorageKey, JSON.stringify(stored)); } catch (_error) {}
    }

    let activeMapParams = new URLSearchParams(window.location.search);

    function writeMapURL() {
      const url = new URL(window.location.href);
      url.search = activeMapParams.toString();
      history.replaceState(history.state, '', url);
    }

    const initialCenter = [<?= json_encode($latitude) ?>, <?= json_encode($longitude) ?>];
    const initialZoom = <?= json_encode($zoom) ?>;
    let requestLimit = <?= json_encode($limit) ?>;
    let viewportBatchSize = <?= json_encode($viewport_batch_size) ?>;
    let pinRadius = Math.max(3, (<?= json_encode($pin_size) ?> / 2 - 1));
    const defaultRequestLimit = requestLimit;
    const defaultViewportBatchSize = viewportBatchSize;
    const restoredLimit = Number(activeMapParams.get('limit'));
    if (Number.isFinite(restoredLimit) && restoredLimit > 0) {
      requestLimit = Math.max(1, Math.min(5000, Math.trunc(restoredLimit)));
      viewportBatchSize = Math.max(1, Math.min(25000, Math.trunc(restoredLimit)));
    }
    const restoredPinSize = Number(activeMapParams.get('pin_size'));
    if (Number.isFinite(restoredPinSize) && restoredPinSize > 0) {
      pinRadius = Math.max(3, (Math.max(8, Math.min(80, restoredPinSize)) / 2 - 1));
    }
    const useCoordCenter = <?= (isset($_GET['useCoordCenter']) || empty($_GET['latitude'])) ? 'true' : 'false' ?>;
    let pinStyle = activeMapParams.get('pin_style') || 'carrier';
    let useCarrierIcons = pinStyle === 'carrier';
    let useConcealedIcons = pinStyle === 'concealed';
    let requestedTags = activeMapParams.get('tags');
    const polyLinkUrl = <?= json_encode($polyLinkUrl) ?>;
    const skipPolyZoom = <?= isset($_GET['skipPolyZoom']) ? 'true' : 'false' ?>;

    const solidPin = color => Object.freeze({ type: 'solid', color });
    const splitPin = (left, right) => Object.freeze({ type: 'split', left, right });
    const snowballPin = Object.freeze({ type: 'snowball' });
    const pinAppearances = {
      unverified: solidPin('#FF0000'),
      verified: solidPin('#4ABE00'),
      weird: solidPin('#0FA7FF'),
      unmapped: snowballPin,
      decom: solidPin('#696969'),
      wip: solidPin('#38FF43'),
      tmobile: solidPin('#FF00FF'),
      verizon: solidPin('#FF0000'),
      dish: solidPin('#FF9707'),
      att: solidPin('#0FA7FF'),
      sprint: solidPin('#FFFB00'),
      unknown: snowballPin,
      tmobile_spk: splitPin('#FF00FF', '#FFFB00'),
      att_spk: splitPin('#0FA7FF', '#FFFB00'),
      verizon_spk: splitPin('#FF0000', '#FFFB00'),
      dish_spk: splitPin('#FF9707', '#FFFB00'),
      sprint_spk: solidPin('#FFFB00'),
      concealed_true: solidPin('#4ABE00'),
      concealed_false: solidPin('#FF0000')
    };

    const map = L.map('mapid', {
      zoomControl: false,
      preferCanvas: true,
      center: initialCenter,
      zoom: initialZoom,
      zoomDelta: 0.888888,
      zoomSnap: 0.00000000001
    });
    // Some older parent scripts refer to the legacy global name.
    const mymap = map;

    // All database pins share one canvas. This avoids thousands of image-backed
    // DOM markers while retaining per-pin hit testing and popup behavior.
    L.Canvas.include({
      _updateCmgmPin(layer) {
        if (!this._drawing || layer._empty()) return;

        const context = this._ctx;
        const point = layer._point;
        const radius = layer._radius;
        const appearance = layer._pinAppearance || snowballPin;

        context.save();
        // A cheap offset silhouette approximates the soft shadow from the old
        // PNG pins without invoking canvas shadowBlur for every live marker.
        context.beginPath();
        context.arc(point.x + 1.25, point.y + 1.5, radius + 0.75, 0, Math.PI * 2);
        context.fillStyle = 'rgba(0, 0, 0, 0.35)';
        context.fill();

        context.beginPath();
        context.arc(point.x, point.y, radius, 0, Math.PI * 2);

        if (appearance.type === 'split') {
          context.save();
          context.clip();
          context.fillStyle = appearance.left;
          context.fillRect(point.x - radius, point.y - radius, radius, radius * 2);
          context.fillStyle = appearance.right;
          context.fillRect(point.x, point.y - radius, radius, radius * 2);
          context.restore();
        } else if (appearance.type === 'snowball') {
          context.fillStyle = '#A8A8A8';
          context.fill();
          context.beginPath();
          context.arc(point.x, point.y, radius * 0.72, 0, Math.PI * 2);
          context.fillStyle = '#FFFFFF';
          context.fill();
        } else {
          context.fillStyle = appearance.color;
          context.fill();
        }

        context.beginPath();
        context.arc(point.x, point.y, radius, 0, Math.PI * 2);
        context.lineWidth = 2;
        context.strokeStyle = '#111111';
        context.stroke();
        context.restore();
      }
    });

    const CmgmCanvasPin = L.CircleMarker.extend({
      initialize(latlng, options = {}) {
        this._pinAppearance = options.pinAppearance || snowballPin;
        L.CircleMarker.prototype.initialize.call(this, latlng, options);
      },

      setPinAppearance(appearance) {
        if (this._pinAppearance !== appearance) {
          this._pinAppearance = appearance;
          this.redraw();
        }
        return this;
      },

      _updatePath() {
        this._renderer._updateCmgmPin(this);
      },

      _getPopupAnchor() {
        return [0, -(this._radius + 2)];
      }
    });

    const pinRenderer = L.canvas({ padding: 0.5, pane: 'markerPane' });

    L.control.zoom({ position: 'topleft' }).addTo(map);
    const baseMapLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors, <a href="https://creativecommons.org/licenses/by-sa/2.0/">CC-BY-SA</a>',
      maxZoom: 22,
      maxNativeZoom: 19,
      minZoom: 3,
      tileSize: 256,
      zoomOffset: 0
    });

    const pinLocations = new Map();
    const persistentInitialPinIds = new Set();
    const outOfBoundsCleanupThreshold = 2000;
    let initialPinBatchCaptured = false;
    let activePinRequest = null;
    const polyMapButtonSpinner = createMapControlSpinner();
    let viewportTimer = null;
    let viewportMoving = false;
    let lastViewportMoveEnd = -Infinity;
    let viewportLoadDelay = 100;

    function normalizeLongitude(value) {
      let longitude = Number(value) % 360;
      if (longitude < -180) longitude += 360;
      if (longitude > 180) longitude -= 360;
      return longitude;
    }

    function pinAppearanceForRecord(record) {
      let iconName = String(record.status || 'unknown').toLowerCase().replace(/[^a-z0-9_]/g, '');

      if (useCarrierIcons) {
        iconName = String(record.carrier || 'unknown').toLowerCase().replace(/-/g, '').replace(/[^a-z0-9_]/g, '');
        const tags = String(record.tags || '').split(',').map(tag => tag.trim()).filter(Boolean);
        if (requestedTags !== 'unmapped') {
          if (tags.includes('sprint_keep')) iconName += '_spk';
          if (tags.includes('decom')) iconName = 'decom';
          else if (tags.includes('unmapped')) iconName = 'unmapped';
        }
      } else if (useConcealedIcons) {
        iconName = 'concealed_' + String(record.concealed);
        const tags = String(record.tags || '').split(',').map(tag => tag.trim()).filter(Boolean);
        if (requestedTags !== 'unmapped') {
          if (tags.includes('unmapped')) iconName = 'unmapped';
        }
      }

      return pinAppearances[iconName] || snowballPin;
    }

    function preparePinRecord(record) {
      const id = String(record.id);
      if (record.latitude === null || record.longitude === null || record.latitude === '' || record.longitude === '') return null;
      const latitude = Number(record.latitude);
      const longitude = Number(record.longitude);
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return null;

      const existing = pinLocations.get(id);
      const appearance = pinAppearanceForRecord(record);
      if (!existing) return { id, latitude, longitude, appearance, existing: null, changed: true };

      const current = existing.getLatLng();
      const positionChanged = current.lat !== latitude || current.lng !== longitude;
      const appearanceChanged = existing._pinAppearance !== appearance;
      const missingFromMap = !map.hasLayer(existing);
      return {
        id,
        latitude,
        longitude,
        appearance,
        existing,
        positionChanged,
        appearanceChanged,
        missingFromMap,
        changed: positionChanged || appearanceChanged || missingFromMap
      };
    }

    function applyPreparedPin(pin) {
      if (pin.existing) {
        if (pin.positionChanged) pin.existing.setLatLng([pin.latitude, pin.longitude]);
        if (pin.appearanceChanged) pin.existing.setPinAppearance(pin.appearance);
        if (pin.missingFromMap) pin.existing.addTo(map);
        return pin.existing;
      }

      const popup = `<iframe class="iframe_box" title="CMGM record ${pin.id}" frameborder="0" src="Map-popup.php?id=${encodeURIComponent(pin.id)}"></iframe>`;
      const marker = new CmgmCanvasPin([pin.latitude, pin.longitude], {
        renderer: pinRenderer,
        pane: 'markerPane',
        radius: pinRadius,
        pinAppearance: pin.appearance,
        interactive: true,
        bubblingMouseEvents: false
      }).bindPopup(popup, { className: 'custom' }).addTo(map);
      pinLocations.set(pin.id, marker);
      return marker;
    }

    function unloadOutOfBoundsPins() {
      if (pinLocations.size <= outOfBoundsCleanupThreshold) return;

      const retainedBounds = map.getBounds().pad(0.15);
      const center = map.getCenter();
      const removalLimit = pinLocations.size - outOfBoundsCleanupThreshold;
      const candidates = [];

      for (const [id, marker] of pinLocations) {
        if (persistentInitialPinIds.has(id)) continue;
        if (!retainedBounds.contains(marker.getLatLng())) {
          candidates.push({
            id,
            marker,
            distance: map.distance(center, marker.getLatLng())
          });
        }
      }

      candidates.sort((a, b) => b.distance - a.distance);
      for (const { id, marker } of candidates.slice(0, removalLimit)) {
        map.removeLayer(marker);
        pinLocations.delete(id);
      }
    }

    function buildPinRequest(mode) {
      const url = new URL('pins.php', window.location.href);
      const currentParams = new URLSearchParams(activeMapParams);
      currentParams.forEach((value, key) => url.searchParams.append(key, value));
      url.searchParams.set('mode', mode);
      url.searchParams.set('limit', mode === 'initial' ? requestLimit : viewportBatchSize);

      const center = map.getCenter();
      url.searchParams.set('centerLat', center.lat);
      url.searchParams.set('centerLon', normalizeLongitude(center.lng));

      if (mode === 'viewport') {
        const bounds = map.getBounds().pad(0.1);
        url.searchParams.set('boundsNELat', Math.min(90, bounds.getNorth()));
        url.searchParams.set('boundsNELon', bounds.getEast());
        url.searchParams.set('boundsSWLat', Math.max(-90, bounds.getSouth()));
        url.searchParams.set('boundsSWLon', bounds.getWest());
      }
      return url;
    }

    function nextAnimationFrame() {
      return new Promise(resolve => requestAnimationFrame(resolve));
    }

    async function renderPinBatch(records, signal) {
      const loadedMarkers = [];
      const changedPins = [];

      // Most viewport responses heavily overlap the pins already on the map.
      // Identify those unchanged records in one inexpensive pass so they do not
      // consume one animation frame for every 60 records.
      for (const record of records) {
        const pin = preparePinRecord(record);
        if (!pin) continue;
        if (pin.changed) changedPins.push(pin);
        else loadedMarkers.push(pin.existing);
      }

      const chunkSize = 60;
      for (let offset = 0; offset < changedPins.length; offset += chunkSize) {
        if (signal.aborted) return [];
        for (const pin of changedPins.slice(offset, offset + chunkSize)) {
          loadedMarkers.push(applyPreparedPin(pin));
        }
        if (offset + chunkSize < changedPins.length) await nextAnimationFrame();
      }
      return loadedMarkers;
    }

    function cancelPinLoad() {
      clearTimeout(viewportTimer);
      viewportTimer = null;
      polyMapButtonSpinner.setScheduled(false);
      activePinRequest?.abort();
    }

    async function loadPins(mode = 'viewport') {
      cancelPinLoad();
      const controller = new AbortController();
      const { signal } = controller;
      const preserveLoadedBatch = !initialPinBatchCaptured;
      activePinRequest = controller;
      const finishSpinner = polyMapButtonSpinner.begin();

      try {
        const response = await fetch(buildPinRequest(mode), {
          signal,
          headers: { Accept: 'application/json' }
        });
        if (signal.aborted) return null;
        if (!response.ok) throw new Error(`Pin request failed with HTTP ${response.status}`);
        const payload = await response.json();
        if (signal.aborted) return null;

        const loadedMarkers = await renderPinBatch(payload.records || [], signal);
        if (signal.aborted) return null;
        if (preserveLoadedBatch) {
          // Include any chunks drawn by an immediately superseded startup
          // request as well as the first request that completes successfully.
          for (const id of pinLocations.keys()) persistentInitialPinIds.add(id);
          initialPinBatchCaptured = true;
        }
        if (mode === 'viewport') unloadOutOfBoundsPins();
        return loadedMarkers;
      } catch (error) {
        if (signal.aborted) return null;
        console.error('Unable to load map pins:', error);
        return [];
      } finally {
        if (activePinRequest === controller) activePinRequest = null;
        finishSpinner();
      }
    }

    window.refreshMapFilters = async parameters => {
      const params = parameters instanceof URLSearchParams
        ? new URLSearchParams(parameters)
        : new URLSearchParams(parameters || window.location.search);

      const numericLimit = Number(params.get('limit'));
      requestLimit = Number.isFinite(numericLimit) && numericLimit > 0
        ? Math.max(1, Math.min(5000, Math.trunc(numericLimit)))
        : defaultRequestLimit;
      viewportBatchSize = Number.isFinite(numericLimit) && numericLimit > 0
        ? Math.max(1, Math.min(25000, Math.trunc(numericLimit)))
        : defaultViewportBatchSize;

      const numericPinSize = Number(params.get('pin_size'));
      const nextPinSize = Number.isFinite(numericPinSize) && numericPinSize > 0
        ? Math.max(8, Math.min(80, numericPinSize))
        : 20;
      pinRadius = Math.max(3, (nextPinSize / 2 - 1));
      pinStyle = params.get('pin_style') || 'carrier';
      useCarrierIcons = pinStyle === 'carrier';
      useConcealedIcons = pinStyle === 'concealed';
      requestedTags = params.get('tags');

      activeMapParams = new URLSearchParams(params);
      writeMapURL();
      cancelPinLoad();
      map.closePopup();
      for (const marker of pinLocations.values()) map.removeLayer(marker);
      pinLocations.clear();
      persistentInitialPinIds.clear();
      initialPinBatchCaptured = false;

      if (!viewportMoving) return loadPins();
    };

    function updateURL() {
      const center = map.getCenter();
      activeMapParams.set('latitude', center.lat);
      activeMapParams.set('longitude', normalizeLongitude(center.lng));
      activeMapParams.set('zoom', map.getZoom());
      activeMapParams.delete('useCoordCenter');
      writeMapURL();
    }

    document.getElementById('openMapDB')?.addEventListener('click', () => {
      const target = new URL('/database/DB.php', window.location.origin);
      const center = map.getCenter();
      target.searchParams.set('latitude', center.lat.toFixed(6));
      target.searchParams.set('longitude', normalizeLongitude(center.lng).toFixed(6));
      const pinOptions = new Set(['pin_style', 'pin_size', 'limit', 'batch_size']);
      for (const [key, value] of new URLSearchParams(window.location.search)) {
        if (!mapContextParameters.has(key) && !pinOptions.has(key)) target.searchParams.append(key, value);
      }
      window.location.assign(target.href);
    });

    window.jumpMapToCoordinates = (latitude, longitude, zoom = 16) => {
      const nextLatitude = Number(latitude);
      const nextLongitude = Number(longitude);
      const nextZoom = Number(zoom);
      if (!Number.isFinite(nextLatitude) || nextLatitude < -90 || nextLatitude > 90) return false;
      if (!Number.isFinite(nextLongitude) || nextLongitude < -180 || nextLongitude > 180) return false;

      map.closePopup();
      map.setView(
        [nextLatitude, normalizeLongitude(nextLongitude)],
        Number.isFinite(nextZoom) ? nextZoom : 16,
        { animate: false }
      );
      return true;
    };

    function parseLatLng(value) {
      const match = String(value).match(/^\s*\(?\s*([+-]?(?:\d+(?:\.\d*)?|\.\d+))\s*,\s*([+-]?(?:\d+(?:\.\d*)?|\.\d+))\s*\)?\s*$/);
      if (!match) return null;

      const latitude = Number(match[1]);
      const longitude = Number(match[2]);
      if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90) return null;
      if (!Number.isFinite(longitude) || longitude < -180 || longitude > 180) return null;
      return [latitude, longitude];
    }

    // Paste to Jump
    document.addEventListener('paste', event => {
      const target = event.target;
      if (
        target instanceof HTMLInputElement
        || target instanceof HTMLTextAreaElement
        || target instanceof HTMLSelectElement
        || target?.isContentEditable
      ) return;

      const pasted = (event.clipboardData || window.clipboardData)?.getData('text') || '';
      const coords = parseLatLng(pasted);
      if (!coords) return;

      const jumpZoom = map.getZoom() < 13 ? 17 : map.getZoom();
      window.jumpMapToCoordinates(coords[0], coords[1], jumpZoom);
    });

    function scheduleViewportLoad() {
      cancelPinLoad();
      const now = performance.now();
      viewportLoadDelay = now - lastViewportMoveEnd <= 1000
        ? Math.min(400, viewportLoadDelay + 100)
        : 100;
      lastViewportMoveEnd = now;
      polyMapButtonSpinner.setScheduled(true);
      viewportTimer = setTimeout(loadPins, viewportLoadDelay);
    }

    map.on('contextmenu', event => {
      const coordinates = `${event.latlng.lat.toFixed(6)}, ${event.latlng.lng.toFixed(6)}`;
      navigator.clipboard?.writeText(coordinates).catch(() => {});
    });

    document.addEventListener('keydown', event => {
      if ((event.shiftKey || event.metaKey) && event.key.toLowerCase() === 'y') {
        updateURL();
        location.reload();
        event.preventDefault();
      }
    });

    function makeControl(id, html, title, clickHandler) {
      return L.Control.extend({
        onAdd() {
          const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-added-button');
          container.id = id;
          if (id === 'polyInfoButton') container.classList.add('poly-info-control');
          container.innerHTML = `<a href="#" title="${title}">${html}</a>`;
          if (id === 'polyMapButton') polyMapButtonSpinner.attach(container);
          L.DomEvent.disableClickPropagation(container);
          if (clickHandler) {
            L.DomEvent.on(container, 'click', event => {
              L.DomEvent.preventDefault(event);
              clickHandler(this.options);
            });
          }
          return container;
        }
      });
    }

    const PolyInfoButton = makeControl('polyInfoButton', '<span style="font-size:22px">&#9650;</span>', 'Polygon cell info');
    const PolyMapButton = makeControl('polyMapButton', <?= json_encode(polyMapControlIconSvg(), JSON_UNESCAPED_SLASHES) ?>, 'Poly Map', options => navigateToPolyMap(Boolean(options.mini)));
    const OpenPolyButton = L.Control.extend({
      onAdd() {
        const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-added-button');
        const target = polyLinkUrl !== '#' ? ' target="_blank" rel="noopener"' : '';
        container.id = 'openPolyButton';
        container.innerHTML = `<a href="${escapeAttribute(polyLinkUrl)}"${target} title="Open Poly page"><span style="font-size:27px">&#8599;</span></a>`;
        L.DomEvent.disableClickPropagation(container);
        return container;
      }
    });

    function escapeAttribute(value) {
      return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    const urlParams = new URLSearchParams(location.search);
    if (urlParams.has('hideui') && !urlParams.has('showPolyLink') && !urlParams.has('marker_latitude') && urlParams.has('polygon')) {
      map.addControl(new PolyInfoButton({ position: 'topleft' }));
    }
    if (!urlParams.has('marker_latitude')) map.addControl(new PolyMapButton({ position: 'topleft', mini: false }));
    if (urlParams.has('marker_latitude')) {
      map.addControl(new PolyMapButton({ position: 'topleft', mini: true }));
      map.addControl(new OpenPolyButton({ position: 'topleft' }));
    }

    function navigateToPolyMap(mini) {
      const center = map.getCenter();
      persistMapFilterState(activeMapParams);
      let carrier = activeMapParams.get('carrier') ?? (mini
        ? sessionStorage.getItem('carrier') || new URLSearchParams(window.parent.location.search).get('carrier') || ''
        : '');
      const excluded = carrier.startsWith('!');
      if (excluded) carrier = carrier.slice(1);

      const plmnMap = {
        'T-Mobile': '310260', ATT: '310410', Verizon: '311480',
        Sprint: '310120', Dish: '313340'
      };
      let plmn = plmnMap[carrier];
      if (!plmn) {
        plmn = [...new Set([...activeMapParams.entries()]
          .filter(([key, value]) => /^plmn_\d+$/.test(key) && value)
          .map(([, value]) => value))].join(',');
      }
      const translatedPlmn = plmn ? `${excluded ? '!' : ''}${plmn}` : '';
      const target = new URL('/poly/Map.php', window.location.origin);
      if (!mini) {
        try {
          const stored = JSON.parse(sessionStorage.getItem('cmgm-poly-map-filter-state-v1') || '{}');
          if (stored && typeof stored === 'object' && !Array.isArray(stored)) {
            for (const [key, value] of Object.entries(stored)) {
              if (key !== 'plmn' && typeof value === 'string' && value !== '') target.searchParams.set(key, value);
            }
          }
        } catch (_error) {}
      }
      target.searchParams.set('latitude', center.lat);
      target.searchParams.set('longitude', normalizeLongitude(center.lng));
      target.searchParams.set('zoom', map.getZoom());
      if (translatedPlmn) target.searchParams.set('plmn', translatedPlmn);
      if (mini) {
        const storedEnb = sessionStorage.getItem('enb');
        target.searchParams.set('mini', storedEnb || '');
      }
      sessionStorage.setItem('polyMapReturnUrl', window.location.href);
      (mini ? window : window.parent).location.href = target.href;
    }

    function parsePolygon() {
      const raw = urlParams.get('polygon');
      if (!raw) return { points: [], markers: [] };

      const values = raw.split(',').map(Number);
      const indexed = [];
      for (let index = 0; index + 1 < values.length; index += 2) {
        if (Number.isFinite(values[index]) && Number.isFinite(values[index + 1])) {
          indexed.push({ originalIndex: index / 2, coords: [values[index], values[index + 1]] });
        }
      }
      if (!indexed.length) return { points: [], markers: [] };

      const centroid = indexed.reduce((sum, point) => [sum[0] + point.coords[0], sum[1] + point.coords[1]], [0, 0])
        .map(value => value / indexed.length);
      indexed.sort((a, b) => Math.atan2(a.coords[1] - centroid[1], a.coords[0] - centroid[0])
        - Math.atan2(b.coords[1] - centroid[1], b.coords[0] - centroid[0]));

      const points = indexed.map(point => point.coords);
      L.polygon(points, { color: '#<?= htmlspecialchars($accent_color, ENT_QUOTES) ?>', weight: 2 }).addTo(map);

      const labels = (urlParams.get('polygonlabels') || '').split(',');
      const uniquePoints = new Map();
      for (const point of indexed) {
        const key = JSON.stringify(point.coords);
        if (!uniquePoints.has(key)) uniquePoints.set(key, { coords: point.coords, labels: [] });
        uniquePoints.get(key).labels.push(labels[point.originalIndex] || '');
      }

      const markers = [];
      for (const point of uniquePoints.values()) {
        const label = point.labels.filter(Boolean).join(', ');
        const marker = L.marker(point.coords, { opacity: 0, interactive: false })
          .bindTooltip(escapeAttribute(label), { permanent: true, direction: 'center', className: 'label-tooltip' })
          .addTo(map);
        markers.push(marker);
      }
      return { points, markers };
    }

    const polygon = parsePolygon();

    <?php if (isset($_GET['marker_latitude'], $_GET['marker_longitude']) && is_numeric($_GET['marker_latitude']) && is_numeric($_GET['marker_longitude'])): ?>
      L.marker([<?= json_encode((float) $_GET['marker_latitude']) ?>, <?= json_encode((float) $_GET['marker_longitude']) ?>]).addTo(map);
    <?php endif; ?>

    async function initializePins() {
      if (useCoordCenter) {
        const markers = await loadPins('initial');
        if (markers === null) return;
        if (markers.length) {
          const markerBounds = L.featureGroup(markers).getBounds().pad(0.2);
          const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
          map.flyToBounds(markerBounds, {
            animate: !reduceMotion,
            duration: 0.20,
            easeLinearity: 0.25
          });
          return;
        }
      } else if (polygon.markers.length && !skipPolyZoom) {
        map.fitBounds(L.featureGroup(polygon.markers).getBounds().pad(0.5), { animate: false });
      }
      await loadPins();
    }

    async function initializeMap() {
      try {
        await initializePins();
      } catch (error) {
        console.error('Unable to initialize map pins:', error);
      } finally {
        // Give the shared marker canvas one paint before tile requests begin.
        await nextAnimationFrame();
        baseMapLayer.addTo(map);
      }
    }

    map.on('movestart', () => {
      viewportMoving = true;
      cancelPinLoad();
    });
    map.on('moveend', () => {
      viewportMoving = false;
      scheduleViewportLoad();
      updateURL();
    });

    initializeMap();

    // Called by the Poly iframe after a successful cell deletion.
    function deleteCell(eNB, rat, plmn, cellId) {
      if (!confirm(`Are you sure you want to delete ${eNB}:${cellId}?`)) return;
      const params = new URLSearchParams({ cells: cellId, enb: eNB, rat, plmn, permanentlyDelete: false });
      fetch(`https://cmgm.us/api/poly/purgeApi.php?${params}`)
        .then(response => {
          if (!response.ok) throw new Error(`Delete failed with HTTP ${response.status}`);
          return response.text();
        })
        .then(() => {
          if (typeof window.parent.refreshPolyFromIframe === 'function') window.parent.refreshPolyFromIframe();
        })
        .catch(error => {
          console.error(error);
          alert('Failed to delete cell.');
        });
    }
  </script>

  <?php if ($showMapFilterUi): ?><script src="/js/db-filter-ui.js"></script><?php endif; ?>

  <?php if (!isset($_GET['hideui']) || $_GET['hideui'] !== 'true') include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
