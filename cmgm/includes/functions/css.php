<?php
$vars = [
    'theme',
    'accent_color',
    'cmgm_edit_panel1_width',
    'cmgm_edit_panel2_width'
];

foreach ($vars as $var) {
    if (!isset($$var) && isset($_COOKIE[$var])) {
        if (!isset($debug_flag)) {
            $debug_flag = 0;
        }
        // Sanitize value: allow only a-zA-Z0-9, -, ., and spaces
        $$var = preg_replace('/[^a-zA-Z0-9\-\. ]/', '', $_COOKIE[$var]);
    }
}
if (empty($theme)) $theme = "black";
if (empty($accent_color)) $accent_color = "ff0000";

echo '<style>:root {--accent-color: #'.$accent_color.'; }</style>' . PHP_EOL;

// Auto-include CSS
// Get filename of current page - remove the file extension - set that as page title (THIS IS IMPORTANT FOR THE CSS CODE)
if (!isset($filename_for_css)) $filename_for_css = basename($_SERVER['PHP_SELF'], '.php');
if (!function_exists('css')) {
    function css($type, $file) {
        if ($file !== "Upload") {
            $php_cwd = ($_SERVER['PHP_SELF'] == '/') ? $_SERVER['DOCUMENT_ROOT'] : '.';
            $pageCss = $php_cwd . "/styles/" . $file . '/' . $type . '.css';
            $sharedCss = $php_cwd . "/styles/" . $type . '.css';
            if (file_exists($pageCss)) { echo '<link rel="stylesheet" href="styles/' . $file . '/' . $type . '.css">' . PHP_EOL; }
            if (file_exists($sharedCss)) { echo '<link rel="stylesheet" href="styles/' . $type . '.css">' . PHP_EOL; }
        } else {
            echo '<link rel="stylesheet" href="database/styles/Upload/' . $type . '.css">' . PHP_EOL;
        }
    }
}

if (str_contains($_SERVER["SCRIPT_FILENAME"], 'Edit.php') && isset($cmgm_edit_panel1_width) && isset($cmgm_edit_panel2_width)) {
    echo '<style>:root {--cmgm_edit_panel1_width: '.($cmgm_edit_panel1_width - 0.005).'%; }</style>' . PHP_EOL;
    echo '<style>:root {--cmgm_edit_panel2_width: '.($cmgm_edit_panel2_width - 0.005).'%; }</style>' . PHP_EOL;
}

// Use Mobile CSS if on Mobile and use Desktop if on Desktop (OBVSLY)
if ($isMobile && !isset($_GET['mini'])) {
    css("mobile-".$theme, $filename_for_css);
    css($theme, $filename_for_css);
    css("mobile", $filename_for_css);
} else {
    css("desktop-".$theme, $filename_for_css);
    css($theme, $filename_for_css);
    css("desktop", $filename_for_css);
}
css("main", $filename_for_css);

// PRIMARY THEME
$primaryThemeCss = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/styles/' . $theme . '.css';
if (is_file($primaryThemeCss)) {
    echo '<link rel="stylesheet" href="/styles/' . $theme . '.css">' . PHP_EOL;
}
?>