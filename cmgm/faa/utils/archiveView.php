<?php
if (empty($result['csv_data'])) return;
$archive = json_decode($result['csv_data'], true);
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($asn) ?> · FAA archive</title>
<link rel="stylesheet" href="/faa/css/index.css">
<h1><?= htmlspecialchars($archive['REPRESENTATIVE NAME'] ?? $asn) ?></h1>
<p>Full FAA details are unavailable. Showing the archived CSV record for <?= htmlspecialchars($asn) ?>.</p>
<dl style="overflow-wrap:anywhere">
<?php foreach ($archive as $field => $value): ?>
  <dt><strong><?= htmlspecialchars($field) ?></strong></dt>
  <dd><?= htmlspecialchars($value) ?></dd>
<?php endforeach; ?>
</dl>
</html>
