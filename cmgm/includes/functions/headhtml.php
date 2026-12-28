<?php 
 if (isset($silent)) return;
 include 'css.php';
 if (!isset($titleOverride)) { ?>
<title>CMGM - <?php echo basename($_SERVER['PHP_SELF'],'.php');?></title>
<?php } ?>
<link rel="icon" type="image/png" href="/images/logo.png">
<meta name="color-scheme" content="<?php if ($theme == "black") { echo 'dark'; } else {echo 'light';} ?>">
<!--
<script type="module">
import 'https://cdn.jsdelivr.net/npm/@pwabuilder/pwaupdate';

const el = document.createElement('pwa-update');
document.body.appendChild(el);
</script>
<meta name="theme-color" content="#fff"/>
<link rel="apple-touch-icon" href="images/icons-192.png">
<link rel='manifest' href='/manifest.json'>
-->
<meta charset="utf-8">
<?php if (!isset($poly)) { ?><meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes"><?php } ?>
<link rel="preload" href="/styles/roboto-regular.woff2" as="font" type="font/woff2" crossorigin>
<style>
  @font-face {
    font-family: 'Roboto';
    font-style: normal;
    font-weight: 400;
    font-display: swap;
    src: url('/styles/roboto-regular.woff2') format('woff2');
  }
  body, input, textarea, button, select {
    font-family: 'Roboto', sans-serif;
  }
</style>