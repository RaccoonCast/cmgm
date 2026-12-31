# FAA case archive

Run from the repository root with PHP CLI, mysqli, curl and MySQL 8.0.21 or newer.
The tool uses the site's localhost SQL configuration. It requires the existing `faa_testing` table.

```sh
php cmgm/faa/cli/import.php --region=AGL --year=2025 --fetch=25
php cmgm/faa/cli/import.php --all --fetch=0
php cmgm/faa/cli/import.php --fetch=100
```

- Region and year filter the FAA Part 77 inventory. Omitting either includes every available value for that dimension. `--all` without filters downloads all listed Part 77 archives. Repeating an import downloads the archives again and merges nonempty fields by ASN. Batches commit every 250 rows. Rerun incomplete archives by region and year.
- Imports default to 25 detail attempts total after the CSV phase. Set `--fetch=0` for CSV only. Run `--fetch=N` alone to continue the outstanding OE queue without downloading archives. Run one worker at a time. It pauses one second between requests, retries missing cases after a day and stops after five consecutive failures.
- CSV refreshes preserve full JSON and never delete missing cases. A successful manual refresh replaces the current API snapshot. This table does not maintain a version history or archive letter PDFs.
- The map searches OE cases by received date, falling back to UTC submission date for API-only cases. The initial cache copy uses the old cache timestamp as the earliest known observation. Archive coverage depends on which files have been imported.
