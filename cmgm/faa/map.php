<?php
$today = new DateTimeImmutable('today', new DateTimeZone('America/Los_Angeles'));
$limits = 'min="1900-01-01" max="' . $today->format('Y-m-d') . '"';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FAA OE/AAA case map · CMGM</title>
  <link rel="stylesheet" href="/js/leaflet.css">
  <link rel="stylesheet" href="css/map.css">
  <script defer src="/js/leaflet.js"></script>
  <script defer src="js/map.js"></script>
</head>
<body>
  <aside>
    <header><h1>FAA OE/AAA case map</h1><a href="/faa/search/">ASN lookup</a></header>
    <form id="search">
      <label>Latitude, longitude
        <input name="coords" required placeholder="37.77, -122.42" autocomplete="off">
      </label>
      <label>Radius (mi)
        <input name="radius" type="number" min="0.1" max="50" step="0.1" required value="5">
      </label>
      <fieldset>
        <legend>Received date · submitted if unavailable</legend>
        <label>From<input name="from" type="date" required <?= $limits ?> value="1960-01-01"></label>
        <label>Through<input name="to" type="date" required <?= $limits ?> value="<?= $today->format('Y-m-d') ?>"></label>
      </fieldset>
      <button>Search cases</button>
    </form>
    <p id="status" role="status">Enter coordinates or click the map to choose a center.</p>
    <div id="results"></div>
  </aside>
  <main id="map" aria-label="FAA case locations"></main>
</body>
</html>
