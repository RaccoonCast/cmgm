<?php
include '../functions.php';
if (empty($latitude)) $latitude = $default_latitude;
if (empty($longitude)) $longitude = $default_longitude;
$filterFormMode = 'search';
?>
<!doctype html>
<html lang="en-us" class="db-search-document">
<head>
  <?php include '../includes/functions/headhtml.php'; ?>
  <?php include __DIR__ . '/../includes/forms/db-filter-styles.php'; ?>
  <script src="/js/db-filter-ui.js" defer></script>
</head>
<body>
  <main class="search-page">
    <h1>Search</h1>
    <?php include __DIR__ . '/../includes/forms/db-filter.php'; ?>
  </main>
  <?php include 'includes/footer.php'; ?>
</body>
</html>
