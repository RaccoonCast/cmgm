<?php
$filterFieldSuggestions = [
  'id', 'date_added', 'status', 'concealed', 'carrier', 'cellsite_type', 'old_cellsite_type',
  'region_lte', 'region_nr', 'id_pattern_match', 'sector_match',
  'other_user_map_primary', 'latitude', 'longitude', 'address', 'city', 'county', 'state', 'zip',
  'LTE_1', 'NR_1', 'edit_history', 'tags', 'site_id', 'notes', 'evidence_score', 'evidence_a', 'evidence_b', 'evidence_c',
  'permit_score', 'trails_match', 'equipment_matches_carrier', 'cellmapper_triangulation',
  'image_evidence', 'verified_by_visit', 'sector_split_match', 'only_reasonable_location',
  'archival_antenna_addition', 'carriers_ruled_out', 'alt_carriers_here', 'edit_date',
  'edit_username', 'edit_userid', 'cm_pin_distance', 'cm_pin_inverted', 'split_sector',
  'sector_configuration', 'special_setup', 'tac_check_date', 'created_by'
];
for ($index = 2; $index <= 9; $index++) $filterFieldSuggestions[] = "LTE_$index";
for ($index = 2; $index <= 6; $index++) $filterFieldSuggestions[] = "NR_$index";
for ($index = 1; $index <= 30; $index++) $filterFieldSuggestions[] = "PCI_$index";
foreach (['extra', 'photo'] as $prefix) {
  foreach (range('a', 'f') as $suffix) $filterFieldSuggestions[] = "{$prefix}_{$suffix}";
}
foreach (range('a', 'c') as $suffix) $filterFieldSuggestions[] = "aerial_{$suffix}";
