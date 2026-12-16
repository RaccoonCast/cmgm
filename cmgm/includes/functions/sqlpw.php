<?php

// Get domain name
$domain = $_SERVER['SERVER_NAME'];

// Get port, assuming it's not 80 or 443
// $port = $_SERVER['SERVER_PORT'] ? ':'.$_SERVER['SERVER_PORT'] : '';
// if ($port === ':80' || $port === ':443') {
//   $port = '';
// }

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') { $isSecure = true; }
elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https' || !empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] == 'on') { $isSecure = true; }
$http = isset($isSecure) ? "https://" : "http://";

$domain_with_http = $http . $domain; //. $port

// SQL Database login info
$isLocal = in_array($_SERVER['HTTP_HOST'], [
    'localhost',
    '127.0.0.1',
    'local.cmgm.us',
    'alpha.cmgm.us'
]);
$servername = "127.0.0.1";
if ($isLocal) $servername = "15.204.87.244";

$db_username = 'cmgm';
$siteroot = $_SERVER['DOCUMENT_ROOT'];

if (strtoupper(substr(PHP_OS, 0, 3))) {
  $password = file_get_contents($siteroot . "/secret_sql_login.hiddenpass", true);
} else {
  $password = file_get_contents($siteroot . "\secret_sql_login.hiddenpass", true);
}
$dbname = 'cmgm';
$usePersistentSql = defined('CMGM_PERSISTENT_SQL') && CMGM_PERSISTENT_SQL;

if ($usePersistentSql) {
    $servername = 'p:' . $servername;
}

$conn = mysqli_connect($servername, $db_username, $password, $dbname);
?>
