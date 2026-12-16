<?php
// URLs for navigation
    $filterParams = $statParams;
    unset($filterParams['limit'], $filterParams['q'], $filterParams['percents_view'], $filterParams['showsql'], $filterParams['chart']);
    $map_url = funHref($domain_with_http . '/map/', array_replace($filterParams, ['useCoordCenter' => '']));
    $db_url = funHref($domain_with_http . '/database/DB.php', array_replace([
        'latitude' => $default_latitude,
        'longitude' => $default_longitude,
        'zoom' => 11,
    ], $filterParams));

    $percentParams = $statParams;
    $showPercentages = isset($percentParams['percents_view']);
    if ($showPercentages) unset($percentParams['percents_view']);
    else $percentParams['percents_view'] = '';
    $percentUrl = funHref('/fun/', $percentParams);
    $percentLabel = $showPercentages ? 'Stats with raw numbers' : 'Stats with percentages';
    $fun_url = funHref($domain_with_http . '/fun/');

    // Output navigation links
    echo '<div id="footerContainer"><footer>';
    echo '<a href='.$domain_with_http.'>Home</a>';
    echo '<a href="'.$map_url.'">Map</a>';
    echo '<a href="'.$db_url.'">DB</a>';
    echo '<span id="divider"></span>';
    echo '<a href="'.$percentUrl.'">'.$percentLabel.'</a>';
    echo '<a href="'.$fun_url.'">Clear all filters</a>';
    echo '</footer></div>'
?>
