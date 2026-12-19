SELECT ID, COMMAND, TIME, STATE, LEFT(INFO, 120) AS QUERY_FRAGMENT
FROM information_schema.PROCESSLIST
WHERE DB = 'dtc_testing';

SELECT trx_mysql_thread_id, trx_state, trx_wait_started
FROM information_schema.innodb_trx
WHERE trx_mysql_thread_id IN (
    SELECT ID FROM information_schema.PROCESSLIST WHERE DB = 'dtc_testing'
);
