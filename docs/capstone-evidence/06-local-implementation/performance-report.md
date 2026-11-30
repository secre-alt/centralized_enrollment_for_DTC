# Experimental local performance

Read-only unauthenticated mix: approximately 80% /login and 20% /apply, randomized per iteration; 1-second think time, 10 seconds per level. Sequential constant-VU runs, 5-second request timeout, stop after any non-200 response. The target is the isolated PHP single-worker development server and dtc_testing; results must not be extrapolated to production or authenticated processing. No institutional acceptance threshold is defined. See hardware.json and raw k6 logs. No lock/capacity consistency claim follows from a read-only workload. Resource utilization was not sampled.

|VUs|Requests|Avg ms|Median ms|p95 ms|p99 ms|Req/s|Error rate|
|---|---:|---:|---:|---:|---:|---:|---:|
|10|18|3493.32|4039.24|4946.97|4990.74|1.80|0.05555555555555555|
|25|Not executed|||||||
|50|Not executed|||||||

100 VUs was not attempted. Check raw logs for abort/error details; a summary file alone does not establish an uninterrupted run. API distributions include static page rendering and database lookups, not payment or enrollment mutations.

Execution outcome: the 10-VU workload was ABORTED after one request reached the 5-second timeout (1/18 requests failed, 5.56%). The table describes partial observations only. The harness stopped and did not attempt 25/50 VUs. No performance acceptance or concurrency consistency conclusion is justified.
