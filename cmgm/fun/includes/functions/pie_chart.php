<?php
$palette = ['#568ee0', '#e27b54', '#55a98b', '#b58cdb', '#dcb54b', '#ca739d', '#52a9bd',
    '#9e685a', '#90ad49', '#715bd0', '#e091ba', '#818795'];
// Match Poly Map's LTE palette, including its fallback for Dish.
$carrierColors = [
    'T-Mobile' => '#b200ae',
    'ATT' => '#0059b2',
    'Verizon' => '#b20000',
    'Sprint' => '#FFEF87',
    'Dish' => '#666',
];
?>
<aside class="stat-box stat-chart" aria-label="Pie charts">
    <?php $hasChart = false; ?>
    <?php foreach ($chartSeries as $title => $counts):
        $counts = array_filter($counts, static fn($count) => $count > 0);
        if (!$counts) continue;
        $hasChart = true;
        arsort($counts, SORT_NUMERIC);
        $totalCount = array_sum($counts);
        $otherLabel = null;
        if (count($counts) > count($palette)) {
            $counts = array_slice($counts, 0, count($palette) - 1, true);
            $otherLabel = 'Other categories';
            while (isset($counts[$otherLabel])) $otherLabel .= ' (grouped)';
            $counts[$otherLabel] = $totalCount - array_sum($counts);
        }
        // Give small slices a visible arc. The legend still uses the exact counts.
        $sliceWidths = array_map(static fn($count) => max(0.65, 100 * $count / $totalCount), $counts);
        $largest = array_search(max($sliceWidths), $sliceWidths, true);
        $sliceWidths[$largest] -= array_sum($sliceWidths) - 100;
        $stops = [];
        $sliceColors = [];
        $end = 0;
        foreach ($sliceWidths as $label => $width) {
            $start = $end;
            $end += $width;
            $color = $title === 'Carrier' ? ($carrierColors[$label] ?? '#666') : $palette[count($stops)];
            $sliceColors[$label] = $color;
            $stops[] = sprintf('%s %.8F%% %.8F%%', $color, $start, $end);
        }
    ?>
        <section class="stat-chart-series">
            <h3><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
            <?php if ($title === 'Creation timelines'): ?>
                <p>Timeline links use the original date windows shown in the stat box.</p>
            <?php endif; ?>
            <div class="stat-chart-layout">
                <div class="stat-pie" aria-hidden="true" style="background: conic-gradient(<?= implode(', ', $stops) ?>)"></div>
                <ul class="stat-chart-legend">
                    <?php foreach ($counts as $label => $count):
                        $percent = 100 * $count / $totalCount;
                        $category = htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8');
                        $filters = $label === $otherLabel ? null : ($chartFilters[$title][$label] ?? null);
                    ?>
                        <li>
                            <span class="stat-chart-swatch" aria-hidden="true" style="background: <?= $sliceColors[$label] ?>"></span>
                            <?php if ($filters === null): ?>
                                <span><?= $category ?></span>
                            <?php else: ?>
                                <a href="<?= funHref('/fun/', array_replace($statParams, $filters)) ?>"><?= $category ?></a>
                            <?php endif; ?>
                            <span><?= number_format((float) $count) ?> (<?= $percent < 0.1 ? '&lt;0.1' : number_format($percent, 1) ?>%)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if (!$hasChart): ?>
        <h3>Pie chart</h3>
        <p>No counts to chart for the current filters.</p>
    <?php endif; ?>
</aside>
