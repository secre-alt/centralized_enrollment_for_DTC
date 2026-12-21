SELECT DATABASE() AS database_name, VERSION() AS version, @@datadir AS data_directory, @@log_bin AS binary_log_enabled;
SELECT ID, COMMAND, TIME, STATE, SUBSTRING_INDEX(TRIM(INFO), ' ', 1) AS statement_type
FROM information_schema.PROCESSLIST WHERE DB = DATABASE() ORDER BY ID;
SELECT EVENT_NAME, COUNT_STAR, ROUND(SUM_TIMER_WAIT / 1000000000000, 2) AS total_seconds,
ROUND(MAX_TIMER_WAIT / 1000000000000, 2) AS max_seconds
FROM performance_schema.events_statements_summary_global_by_event_name
WHERE EVENT_NAME LIKE 'statement/sql/%' ORDER BY SUM_TIMER_WAIT DESC LIMIT 10;
SELECT COUNT(*) AS pending_metadata_locks FROM performance_schema.metadata_locks WHERE LOCK_STATUS = 'PENDING';
SELECT COUNT(*) AS innodb_lock_waits FROM performance_schema.data_lock_waits;
