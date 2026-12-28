<?php
$hasAllBtn = isset($carrier) && !isMobile() && (isset($LTE_1_mv) || ($carrier == 'Dish' && isset($NR_1_mv)));
$hasLte1Link = isset($LTE_1_mv) && in_array((string)($other_user_map_primary ?? ''), ['true', '', 'false'], true);
$pinDigitCount = (int)$hasLte1Link
  + (int)isset($LTE_2_mv)
  + (int)isset($LTE_3_mv)
  + (int)isset($LTE_4_mv)
  + (int)isset($NR_1_mv)
  + (int)isset($NR_2_mv)
  + (int)isset($NR_3_mv);
$hasPinDash = (isset($NR_1_mv) || isset($NR_2_mv) || isset($NR_3_mv)) && isset($LTE_1_mv);
$pinTotalItems = (int)$hasAllBtn + $pinDigitCount + (int)$hasPinDash;
$pinPaddedItems = $pinDigitCount + (int)$hasPinDash;
$pinGaps = max(1, $pinTotalItems - 1);
$pinPadded = max(1, $pinPaddedItems);
// Conservative width budget in em: digits (~0.58em), All button + border (~1.6em), dash (~0.38em)
$pinBaseNum = max(1, round($pinDigitCount * 0.58 + ($hasAllBtn ? 1.6 : 0) + ($hasPinDash ? 0.38 : 0), 2));
?>
<span class="pin-links" style="--pin-base-num: <?= $pinBaseNum ?>; --pin-gaps: <?= $pinGaps ?>; --pin-padded: <?= $pinPadded ?>;">
<?php if (isset($carrier) && !isMobile() & (isset($LTE_1_mv) || $carrier == 'Dish' && isset($NR_1_mv))) { ?>
  <input type="button" value="All" id="pin-all-button" style="padding: 0em; margin: 0em; cursor: pointer;" class="pad-small-link pad-small-link-mobile2">
  <script>
  document.getElementById("pin-all-button").addEventListener("click", function() {
    <?php if (isset($LTE_1_mv) && $other_user_map_primary != "true") { echo 'window.open("'. $LTE_1_mv . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($LTE_2_mv)) { echo 'window.open("'. $LTE_2_mv . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($LTE_3_mv)) { echo 'window.open("'. $LTE_3_mv . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($LTE_4_mv)) { echo 'window.open("'. $LTE_4_mv . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($NR_1_mv))  { echo 'window.open("'. $NR_1_mv  . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($NR_2_mv))  { echo 'window.open("'. $NR_2_mv  . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    if (isset($NR_3_mv))  { echo 'window.open("'. $NR_3_mv  . '#closeTab", "_blank", "noreferrer, noopener");' . PHP_EOL; }
    ?>
    return false;
  });
  </script>
<?php } ?>

<?php if (isset($LTE_1_mv) && ($other_user_map_primary == "true")) { ?> <a rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2 error" target="_blank" href="<?php if (isset($LTE_1_mv)) echo $LTE_1_mv; ?>" >1</a><?php } ?>
<?php if (isset($LTE_1_mv) && ($other_user_map_primary == "")) { ?><a
rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2 warning" target="_blank" href="<?php if (isset($LTE_1_mv)) echo $LTE_1_mv; ?>" ><?php if (isMobile()) echo "LTE_"?>1</a><?php } ?><?php if (isset($LTE_1_mv) && ($other_user_map_primary == "false")) { ?><a
rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2" href="<?php if (isset($LTE_1_mv)) echo $LTE_1_mv; ?>" onclick="event.preventDefault(); window.open('<?php if (isset($LTE_1_mv)) echo $LTE_1_mv; ?>#closeTab', 'noreferrer', 'noopener');" ><?php if (isMobile()) echo "LTE_"?>1</a><?php } if (isset($LTE_2_mv)) { ?><a
rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2" href="<?php if (isset($LTE_2_mv)) echo $LTE_2_mv; ?>" onclick="event.preventDefault(); window.open('<?php if (isset($LTE_2_mv)) echo $LTE_2_mv; ?>#closeTab', 'noreferrer', 'noopener');" ><?php if (isMobile()) echo "LTE_"?>2</a><?php } if (isset($LTE_3_mv)) { ?><a
rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2" href="<?php if (isset($LTE_3_mv)) echo $LTE_3_mv; ?>" onclick="event.preventDefault(); window.open('<?php if (isset($LTE_3_mv)) echo $LTE_3_mv; ?>#closeTab', 'noreferrer', 'noopener');" ><?php if (isMobile()) echo "LTE_"?>3</a><?php } if (isset($LTE_4_mv)) { ?><a
rel="noreferrer noopener" class="pad-small-link pad-small-link-mobile2" href="<?php if (isset($LTE_4_mv)) echo $LTE_4_mv; ?>" onclick="event.preventDefault(); window.open('<?php if (isset($LTE_4_mv)) echo $LTE_4_mv; ?>#closeTab', 'noreferrer', 'noopener');" ><?php if (isMobile()) echo "LTE_"?>4</a><?php } ?>

<?php
if ((isset($NR_1_mv) OR isset($NR_2_mv) OR isset($NR_3_mv)) & isset($LTE_1_mv)) { ?><span class="pad-small-link pad-small-link-mobile3">-</span><?php }
if (isset($NR_1_mv)) { ?><a class="pad-small-link pad-small-link-mobile2" rel="noreferrer noopener" href="<?php if (isset($NR_1_mv)) { echo $NR_1_mv; }?>"  onclick="event.preventDefault(); window.open('<?php if (isset($NR_1_mv)) echo $NR_1_mv; ?>#closeTab', 'noreferrer', 'noopener');"><?php if (isMobile()) echo "NR_"?>1</a><?php }
if (isset($NR_2_mv)) { ?><a class="pad-small-link pad-small-link-mobile2" rel="noreferrer noopener" href="<?php if (isset($NR_2_mv)) { echo $NR_2_mv; }?>"  onclick="event.preventDefault(); window.open('<?php if (isset($NR_2_mv)) echo $NR_2_mv; ?>#closeTab', 'noreferrer', 'noopener');"><?php if (isMobile()) echo "NR_"?>2</a><?php }
if (isset($NR_3_mv)) { ?><a class="pad-small-link pad-small-link-mobile2" rel="noreferrer noopener" href="<?php if (isset($NR_3_mv)) { echo $NR_3_mv; }?>"  onclick="event.preventDefault(); window.open('<?php if (isset($NR_3_mv)) echo $NR_3_mv; ?>#closeTab', 'noreferrer', 'noopener');"><?php if (isMobile()) echo "NR_"?>3</a><?php } ?>

<?php if (!isMobile()) { ?>
<script>
  for (const link of document.currentScript.parentElement.querySelectorAll('a[href*="&RAT=LTE&"]')) {
    const key = 'cmgm-visited-pin:' + link.href;
    try {
      if (sessionStorage.getItem(key)) link.classList.add('cmgm-pin-visited');
    } catch {}

    const markVisited = event => {
      if (event.type === 'auxclick' && event.button !== 1) return;
      link.classList.add('cmgm-pin-visited');
      try { sessionStorage.setItem(key, '1'); } catch {}
    };
    link.addEventListener('click', markVisited);
    link.addEventListener('auxclick', markVisited);
  }
</script>
<?php } ?>
</span>