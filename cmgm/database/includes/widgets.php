<?php
$plmn = match (trim($carrier ?? '')) {
    'T-Mobile' => '310260',
    'Verizon' => '311480',
    'ATT' => '310410',
    default => '0'
};

$rats = ["LTE", "NR"];
foreach ($rats as $rat) {
$max = ($rat == "LTE") ? 9 : 6;
for ($i = 1; $i <= $max; $i++) {
  if (!empty(${$rat . "_" . $i})) {
    @${$rat . "_enbs"} .= ${$rat . "_" . $i} . ",";
  }
}
}

$url_for_poly_map = "https://cmgm.us/poly/Map.php?latitude=$latitude&longitude=$longitude&zoom=16";

if (isset($LTE_enbs)) {
  $lte_enb_list = substr($LTE_enbs, 0, -1);
  $url_for_poly_map .= "&rat=LTE";
} 
if (isset($NR_enbs))  {
  $nr_gnb_list = substr($NR_enbs, 0, -1);
  $url_for_poly_map .= "&rat=NR";
} 

$url_for_surro_desktop = null;
if (!isset($lte_enb_list) && !isset($NR_enbs)) {
  $url_for_surro_desktop = "surro://coverage/location?lat=$latitude&lon=$longitude&plmn=$plmn&rat=lte&clearfilter=true";
} else {
  if (isset($lte_enb_list)) {
    $url_for_surro_desktop_lte = "surro://coverage/sites?ids=$lte_enb_list&tac=$region_lte&plmn=$plmn&lat=$latitude&lon=$longitude&rat=lte";
  }
  if (isset($nr_gnb_list)) {
    $url_for_surro_desktop_nr = "surro://coverage/sites?ids=$nr_gnb_list&tac=$region_nr&plmn=$plmn&lat=$latitude&lon=$longitude&rat=nr";
  }
}

if (isset($id)) $reader_url = "Reader.php?id=$id";
if (isset($id)) $delete_url = "Edit.php?id=$id&delete=false";
$antenna_search_url = "https://www.antennasearch.com/map?q=$latitude,$longitude";
$poly_map = $url_for_poly_map;
$url_for_surro = $url_for_surro_desktop_lte ?? $url_for_surro_desktop_nr ?? $url_for_surro_desktop;
$url_for_look_around = "https://lookmap.skzk.dev/#c=20/$latitude/$longitude&p=$latitude/$longitude&a=360/34.00";
if (isset($id)) $url_for_cmgm = "'https://cmgm.us/$id'";
if (isset($id)) $lock_url = "Edit.php?lock_status=lock&id=$id";
if (isset($id)) $unlock_url = "Edit.php?lock_status=unlock&id=$id";
if (isset($id)) $new_record_url = "Edit.php?new&from=$id";
?>