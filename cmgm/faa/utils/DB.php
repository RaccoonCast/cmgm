<?php

const FAA_MAP_TITLE = "COALESCE(
  NULLIF(TRIM(JSON_VALUE(data, '$.formRepOwnerDisplayName')), ''),
  NULLIF(TRIM(JSON_VALUE(data, '$.sponsorOwnerDisplayName')), ''),
  NULLIF(TRIM(representative_name), ''), NULLIF(TRIM(sponsor_name), ''), asn
)";

function fetchFromDb(mysqli $conn, string $asn): ?array
{
  try {
    // enable exceptions on error
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $stmt = $conn->prepare("SELECT * FROM faa_testing WHERE asn = ?");
    $stmt->bind_param("s", $asn);
    $stmt->execute();

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();
    return $row !== null ? $row : null;
  } catch (mysqli_sql_exception $e) {
    error_log("fetchFromDb error: " . $e->getMessage());
    return null;
  }
}

function addToDb(mysqli $conn, string $asn, string $json): bool
{
  $case = json_decode($json, true);
  if (($case['asn'] ?? null) !== $asn || isset($case['code']) || empty($case['caseId'])) {
    return false;
  }
  $point = $case['pointConverted'] ?? [];
  $submitted = $case['submittedOn'] ?? $case['submittedOnDate'] ?? null;
  $date = is_numeric($submitted) ? gmdate('Y-m-d', (int) ($submitted / 1000)) : null;
  // Preserve archive values while allowing API-only cases to refresh.
  $stmt = $conn->prepare("INSERT INTO faa_testing
    (asn, data, latitude, longitude, representative_name, sponsor_name, submitted_date,
     structure_type, height_agl, status, last_updated, first_seen, last_seen)
    VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW(),NOW()) AS incoming
    ON DUPLICATE KEY UPDATE
      latitude=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.latitude),incoming.latitude,faa_testing.latitude),
      longitude=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.longitude),incoming.longitude,faa_testing.longitude),
      representative_name=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.representative_name),incoming.representative_name,faa_testing.representative_name),
      sponsor_name=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.sponsor_name),incoming.sponsor_name,faa_testing.sponsor_name),
      submitted_date=COALESCE(incoming.submitted_date,faa_testing.submitted_date),
      structure_type=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.structure_type),incoming.structure_type,faa_testing.structure_type),
      height_agl=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.height_agl),incoming.height_agl,faa_testing.height_agl),
      status=COALESCE(IF(faa_testing.archive_updated IS NULL,NULL,faa_testing.status),incoming.status,faa_testing.status),
      data=incoming.data, last_updated=incoming.last_updated,
      last_seen=GREATEST(faa_testing.last_seen,incoming.last_seen)");
  return $stmt->execute([
    $asn, $json, $point['latitude'] ?? null, $point['longitude'] ?? null,
    $case['formRepDisplayName'] ?? null, $case['sponsorDisplayName'] ?? null, $date,
    $case['structureTypeLabel'] ?? null, $case['heightAglFoot'] ?? null,
    $case['caseStatus'] ?? null
  ]);
}
