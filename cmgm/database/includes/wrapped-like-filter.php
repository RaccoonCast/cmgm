<?php

function wrappedLikeCondition($conn, string $key, $value): ?string
{
  if (!is_string($value) || strlen($value) <= 2 || !str_starts_with($value, '%') || !str_ends_with($value, '%')) {
    return null;
  }

  static $columns;
  if ($columns === null) {
    require __DIR__ . '/filter-fields.php';
    $columns = array_fill_keys(array_map('strtolower', $filterFieldSuggestions), true);
  }
  $column = strtolower($key);
  if (!isset($columns[$column])) return null;

  $pattern = mysqli_real_escape_string($conn, $value);
  return " AND `$column` LIKE '$pattern'";
}
