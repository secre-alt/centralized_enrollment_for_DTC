# Security verification

This is a controlled local regression and source review, not exhaustive penetration testing. Exact-method results are in security-test-matrix.csv; unreviewed mappings remain open. SEC-01 uses the additional dashboard-count/403 test; its separate JUnit evidence is additional-scenarios.xml. The authenticated role-pages journey also checked staff URL denials.

Implemented controls: role middleware in routes/web.php; controller ownership checks; session invalidation in AccountSessionSecurityTest; password hashing and single-use activation in PortalAccountProvisioningService; web CSRF middleware (real HTTP harness exercises it); request/file validation; private proof access; signed expiring verification links; login/recovery/admission rate limits; session-bound submission tokens; transactional offering/slot locks; audit actors; retained original financial identity.

No reCAPTCHA reference was found in active app, routes, config, resources or dependency manifests. Historical prose is not an implemented control. PublicApplicationSubmissionRateLimitTest verifies 429 and token replay rejection. Cookies use HttpOnly and SameSite=lax in config/session.php; the secure flag depends on environment. Local HTTP does not establish production HTTPS/session settings.

Do not infer that every negative test checks every field or disclosure channel. The source method identifies exactly which response and unchanged-state assertions executed. Missing business rules, deployment controls and institutional acceptance remain outside this review.
