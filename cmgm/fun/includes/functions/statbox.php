<?php
    function funHref($path, array $params = []) {
      $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
      return htmlspecialchars($path . ($query === '' ? '' : '?' . $query), ENT_QUOTES, 'UTF-8');
    }

    function statBox($file, $db_vars, $conn, array $statParams) {
      $limit = isset($statParams['q']) ? 99999 : $statParams['limit'];
      $showChart = isset($statParams['q']);
      if ($showChart) {
        $chartSeries = [];
        $chartFilters = [];
      }
      // Count templates append filters to this URL, so it always includes a query.
      $current_url = funHref('/fun/', $statParams);
      echo '<div class="statistics-container' . ($file == 'count_tower_properties.php' ? ' tower-container' : '') . ($showChart ? ' stat-with-chart' : '') . '">';
      echo '<div class="stat-box '.'">';
      echo '<div class="stat-content">';
      include "includes/counts/$file";
      echo '</div>';
      $detailParams = array_replace($statParams, ['q' => $file]);
      unset($detailParams['chart']);
      $api_link = funHref('/api/pciplus/fun.php', $detailParams);
      echo '<div class="bottomlink">';

      if (!isset($_GET['q'])) {
          echo '<a href="'. funHref('/fun/', $detailParams) . '">Pie Chart View </a> | ';
        } else {
          $overviewParams = $statParams;
          unset($overviewParams['q'], $overviewParams['chart']);
          echo '<a href="'.funHref('/fun/', $overviewParams).'">View all stats</a> | ';
        }

        echo '<a href="#" onclick="hideStatBox(this);">Hide Me </a> | ';
        echo '<a href="'.$api_link.'">API Link</a>';
        echo '</div></div>';
        if ($showChart) include __DIR__ . '/pie_chart.php';
        echo '</div>';
    }


?>
