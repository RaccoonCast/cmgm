<?php 
$allowGuests = true;
include __DIR__ . '/../functions.php'; ?>
<!doctype html>
<html lang="en">
<head>
  <?php
 include __DIR__ . "/../includes/functions/headhtml.php";
  $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
  ?>
</head>
<body class="body">
<p style="margin: 0; padding: 12px;">
<?php
$result = $conn->query("SELECT notes FROM db WHERE id = $id LIMIT 1");
$notes = $result->fetch_row()[0] ?? '';
echo nl2br($notes);
?>
<br>
<br>
<button onclick="history.back()">Back</button>
</p>
</body>
</html>

