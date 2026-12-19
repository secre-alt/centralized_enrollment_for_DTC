# REL-03 architecture and authorization

The user authorized bringing **REL-03 (original P2)** forward from Batch 2 solely to unblock Batch 0. No other corrective batch is authorized. Production approval remains withheld. Execution and acceptance status are recorded in the [regression report](../../../regression-verification-report.md); this document explains the frozen candidate.

## Root cause and correction

Laravel's normal `StartSession` middleware saves every stateful response. `Store::save()` ages flash and writes the complete loaded session snapshot. A poll between a rejected POST and its redirected GET consumes errors/input; a poll loaded before the POST can overwrite the POST's newer feedback. A late writer can also recreate a session destroyed by logout.

The small `App\Http\Middleware\StartSession` extension delegates all ordinary requests to Laravel unchanged. Only the named `notifications.poll` and `cashier.notifications.poll` routes load the session and collect garbage without saving it, changing the previous URL, renewing its storage lifetime or issuing its main session cookie. All downstream authentication, authorization, account, inactivity and CSRF middleware still executes. Destruction through the configured session handler remains immediate. The constructor retains the cache resolver needed by Laravel's optional session blocking.

Polling resolves the existing session identity with the remember cookie temporarily absent. Otherwise Laravel's recaller can restore authentication, emit its login event and restart inactivity on every background request, without a persisted session. A valid session identity restores the request cookie so normal logout/expiry can delete the client cookie. Without an established login, the poll remains unauthorized and leaves the client's remember cookie intact for a later foreground request. The permanent credentialed regression checks restoration, subsequent polling and idle expiry. A real HTTP probe also uses the server-issued cookie in a separate browser context.

`EnforceAccountSession` uses its existing expiry/invalidation path when a stored authenticated polling session lacks an inactivity marker. This protects legacy sessions whose marker cannot now be initialized by a read-only poll. Normal login supplies the marker; legacy foreground initialization remains unchanged. A legacy tab can require one new sign-in. Existing idle deadlines and revocation checks are preserved.

`Handler::$dontFlash` adds `_token` and `token` to its existing password exclusions. Validation retains permitted old input without those credentials. This is not a claim that every controller's explicit `withInput()` call has received a separate sensitive-content audit.

## Alternatives considered

- `reflash()` solves sequential aging but retains stale whole-session writes and resurrection.
- Locking only polling does not coordinate ordinary form writers. Locking every route expands contention and deployment requirements beyond this correction.
- Globally retaining flash defeats its intended expiration. Disabling polling or adding a delay conceals the race.
- Raising session or request timeouts weakens the wrong control and does not address write ordering.

The selected approach changes the common session boundary once, preserves foreground behavior and makes background reads incapable of writing an older snapshot.

## Scope and evidence

Application changes: `app/Http/Kernel.php`, new `app/Http/Middleware/StartSession.php`, `app/Exceptions/Handler.php`, and the narrow legacy guard in `app/Http/Middleware/EnforceAccountSession.php`. Persistent regressions: new `tests/Unit/NotificationPollingSessionTest.php` (13 cases) and `tests/Feature/NotificationFeedbackSessionTest.php` (5 cases). Original browser and worker sources/assertions remain unchanged. No migration, dependency, operational record or deployment setting changes.

File and array handlers are exercised with controlled request interleavings. Two actual PHP processes also share one authenticated file session, including a held older poll, later form save, and redirect. Database, Redis and cookie-session paths were inspected in framework code; their production runtime acceptance is not claimed. Polling does not extend storage TTL; foreground activity remains responsible for renewal.

Before-fix evidence includes six failures in eight controlled session cases, a legacy missing-marker rejection failure, and a credentialed remember-cookie rejection failure. The first JSON remember diagnostic did not send cookies and is explicitly invalid as authentication evidence. Corrected tests send credentials. Earlier harness/fixture errors, incomplete runs and preliminary passing candidates remain recorded separately. Only `rel03-qualified-*` executions qualify the final remember-cookie candidate; see their native logs and JUnit files in this directory.

The four historical academic worker failures remain an independent investigation. Those workers invoke domain services without notification HTTP polling. Subsequent passing lock proofs cannot establish the cause of an earlier failed wait/completion assertion. CPU/memory pressure and standby observations are evidence about the environment, not proof of every failure's cause.

Revised order: authorized REL-03 prerequisite, Batch 0 closure review, then the original Batch 1 only after review. Batch 2 must reference REL-03's final disposition without counting or implementing it twice. Staging, manual accessibility, recovery drills and institutional UAT remain outstanding.
