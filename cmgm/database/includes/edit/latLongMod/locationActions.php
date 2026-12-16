<?php
$locationCoordinates = trim((string) @$latitude) . ',' . trim((string) @$longitude);
$locationLocality = trim(
    trim((string) @$city) . ', ' . trim((string) @$state) . ' ' . trim((string) @$zip),
    " ,"
);
$locationAddress = implode(', ', array_filter([
    trim((string) @$address),
    $locationLocality,
], static fn($value) => $value !== ''));
$locationGoogleMapsUrl = 'https://www.google.com/maps/place/' . $locationCoordinates
    . '/@' . $locationCoordinates . ',20z/data=!3m1!1e3';

$locationActions = [
    [
        'type' => 'open',
        'label' => 'Open in Google Maps',
        'desktop_label' => 'Lat/Lon',
        'title' => 'Open location in Google Maps',
        'value' => $locationGoogleMapsUrl,
    ],
    [
        'type' => 'copy',
        'label' => 'Copy lat,lng',
        'desktop_label' => '📋',
        'title' => 'Copy latitude,longitude',
        'value' => $locationCoordinates,
    ],
    [
        'type' => 'copy',
        'label' => 'Copy address',
        'desktop_label' => '📋',
        'title' => 'Copy address',
        'value' => $locationAddress,
    ],
];

if (!function_exists('renderLocationActions')) {
    function renderLocationActions(array $actions, string $mode): void
    {
        if ($mode === 'desktop') {
            $mapsAction = $actions[0];
            echo '<a id="addr_gmaps" target="_blank" rel="noopener" href="'
                . htmlspecialchars($mapsAction['value'], ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($mapsAction['desktop_label'], ENT_QUOTES, 'UTF-8') . '</a>';
            echo '<span class="floatright">';
            foreach (array_slice($actions, 1) as $action) {
                $value = htmlspecialchars(
                    json_encode($action['value'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                    ENT_QUOTES,
                    'UTF-8'
                );
                echo '<a href="javascript:;" class="nounderline pad-small-link" title="'
                    . htmlspecialchars($action['title'], ENT_QUOTES, 'UTF-8')
                    . '" onclick="copyToClipboard(' . $value . ')">'
                    . $action['desktop_label'] . '</a>';
            }
            echo '</span>';
            return;
        }

        echo '<div class="mobile-location-actions">';
        foreach ($actions as $action) {
            $value = htmlspecialchars(
                json_encode($action['value'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                ENT_QUOTES,
                'UTF-8'
            );
            $onclick = $action['type'] === 'open'
                ? "window.open({$value}, '_blank', 'noopener')"
                : "copyToClipboard({$value})";
            echo '<input type="button" class="cmgm-btn inline-btn mobile-location-action" title="'
                . htmlspecialchars($action['title'], ENT_QUOTES, 'UTF-8')
                . '" onclick="' . $onclick . '" value="'
                . htmlspecialchars($action['label'], ENT_QUOTES, 'UTF-8') . '">';
        }
        echo '</div>';
    }
}
