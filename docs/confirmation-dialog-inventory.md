# DTC EMS confirmation dialog inventory

December 14 calendar follow-up: public examination booking uses the portal date/time picker and retains its shared confirmation, validation and Escape/focus behavior. The request button now has native submit/form attributes for the no-JavaScript session dropdown; the shared confirmation still intercepts it when JavaScript is available. Dialog wording and geometry are unchanged.

December 14 tracking fixes retain the existing application approval confirmation. When examination intake is enabled, ordinary non-freshman approval additionally requires Registrar classification evidence in its existing form; native validation must run before confirmation/submission and the server audits that evidence. Freshman examination confirmation continues to create no account. Delivery retry uses an ordinary POST action and does not change qualification. No shared dialog geometry or confirmation labels were changed.

December 8 examination implementation adds shared declarative confirmations in `public/application/examination.blade.php` (request appointment), `registrar/applications/show.blade.php` (confirm admission), and `registrar/entrance-examinations/index.blade.php` (booking/attendance and result actions). All use `data-dtc-confirm`, native form validation, generated operation keys and the existing shared component. No dialog geometry or CSS was added. Browser acceptance is recorded separately in the examination implementation report.

Modal-label follow-up: cash payment now uses “Record cash payment” on the trigger and confirmation title. Payment and enrollment rejection stages read “Reject…” → “Review rejection” → “Reject”. The promotion review action reads “Promote to alumni”; its final shared confirmation remains “Promote”. Document assessment/status footers place Cancel before the primary action. Profile cropping uses “Use crop” (English/Filipino translations) with the existing save reminder; rotation controls have explicit accessible names. Submission handlers and consequences are unchanged.

Rotation tools now occupy their own toolbar so they do not compete with Cancel and Crop/Use crop in the equal-column footer. Verification: 64 modal fixtures (including the current dashboard crop partial), 12 shared confirmation combinations, six confirmation/photo JavaScript tests, inventory and syntax/whitespace checks. Screenshots were inspected. These are fixtures, not live role acceptance. `PromotionReviewFlowTest` stopped before assertions with three setup errors at the existing `dtc_testing.application_email_changes` foreign-key migration (MySQL errno 150); authenticated role checks could not be established from that run.

December 4 appointment flow follow-up: the consultation Confirm trigger is shown only before its scheduled start, using the shared slot helper. It continues to use the existing shared confirmation dialog; no new dialog geometry or action handling was introduced. The generated inventory remains under `storage/framework/testing/confirmation-standardization/inventory-after.json`.

The subsequent visual pass restyles the queue's Confirm trigger alongside Check in and Complete and replaces the Details label with an accessible eye icon. Confirmation titles, messages, tones, validation and submission handling remain unchanged. Shared modal/confirmation fixtures and the source inventory were checked again.

Source inventory captured before implementation and reconciled after consolidation on November 29, 2026. There are 42 entry points: 31 declarative, 3 automatic delete form, 2 runtime attributes, 6 programmatic. Hidden DELETE forms and shared handlers can overlap declarative/runtime triggers; this is not a count of distinct rendered dialogs. The inventory excludes archived .bak files, password-confirmation inputs, email confirmation pages and acknowledgement checkboxes that are not dialogs.

All active confirmations now use the shared Blade component and stylesheet. The old dashboard photo confirmation maps to the programmatic preview caller below. For dynamic labels, translation keys and defaults, this table preserves the source expression rather than guessing the rendered value. “Cancel” is the default secondary label; appointment cancellation deliberately uses “Keep appointment”.

Document fee payment review adds three declarative confirmations (standalone and bundle forms share these triggers): Record cash payment? / Record (warning), Verify GCash payment? / Verify (warning), and Reject payment? / Reject (danger). Each identifies the request or appointment and its payment consequence. Native form validation runs before opening the shared dialog. The current source scan inventories 48 entry points; the opening count describes the original consolidation snapshot.

The declarative controls also pass through the legacy DELETE handler only after explicit confirmation has marked their form confirmed. The two hidden media-removal forms are runtime-trigger targets, not extra user-facing dialogs. The generic programmatic handlers cover automatic DELETE forms and any legacy data-confirm attribute; their default text remains a fallback for future callers.

| Source | Entry type | Current title | Previous primary label | Current primary label | Secondary label |
| --- | --- | --- | --- | --- | --- |
| [resources/views/cashier/document-payments/show.blade.php](../resources/views/cashier/document-payments/show.blade.php) | declarative | Record cash payment? | Record and verify payment | Record | Cancel |
| [resources/views/cashier/document-payments/show.blade.php](../resources/views/cashier/document-payments/show.blade.php) | declarative | Verify GCash payment? | Confirm funds received | Verify | Cancel |
| [resources/views/cashier/document-payments/show.blade.php](../resources/views/cashier/document-payments/show.blade.php) | declarative | Reject payment? | Reject and notify requester | Reject | Cancel |
| [resources/views/admin/programs/index.blade.php:79](../resources/views/admin/programs/index.blade.php#L79) | declarative | Delete program? | Delete Program | Delete | Cancel |
| [resources/views/admin/programs/partials/subjects-card.blade.php:149](../resources/views/admin/programs/partials/subjects-card.blade.php#L149) | declarative | Remove subject? | Remove Subject | Remove | Cancel |
| [resources/views/admin/programs/subjects.blade.php:136](../resources/views/admin/programs/subjects.blade.php#L136) | declarative | Remove subject? | Remove Subject | Remove | Cancel |
| [resources/views/admin/settings/backup.blade.php:44](../resources/views/admin/settings/backup.blade.php#L44) | declarative | Create backup now? | Backup Now | Create backup | Cancel |
| [resources/views/admin/settings/backup.blade.php:130](../resources/views/admin/settings/backup.blade.php#L130) | declarative | Delete backup? | Delete Backup | Delete | Cancel |
| [resources/views/admin/settings/general.blade.php:266](../resources/views/admin/settings/general.blade.php#L266) | automatic delete form | Delete item? (fallback) | Delete (fallback) | Delete (fallback) | Cancel |
| [resources/views/admin/settings/general.blade.php:270](../resources/views/admin/settings/general.blade.php#L270) | automatic delete form | Delete item? (fallback) | Delete (fallback) | Delete (fallback) | Cancel |
| [resources/views/admin/settings/general.blade.php:302](../resources/views/admin/settings/general.blade.php#L302) | runtime attributes | Remove logo? | Remove Logo | Remove | Cancel |
| [resources/views/admin/settings/general.blade.php:312](../resources/views/admin/settings/general.blade.php#L312) | runtime attributes | Remove favicon? | Remove Favicon | Remove | Cancel |
| [resources/views/admin/users/index.blade.php:198](../resources/views/admin/users/index.blade.php#L198) | declarative | Delete user? | Delete | Delete | Cancel |
| [resources/views/cashier/payments/_payment-content.blade.php:203](../resources/views/cashier/payments/_payment-content.blade.php#L203) | declarative | Verify GCash payment? | Verify | Verify | Cancel |
| [resources/views/cashier/payments/_payment-content.blade.php:218](../resources/views/cashier/payments/_payment-content.blade.php#L218) | declarative | Record cash payment? | Confirm | Record | Cancel |
| [resources/views/cashier/payments/_payment-content.blade.php:235](../resources/views/cashier/payments/_payment-content.blade.php#L235) | declarative | Reject payment? | Reject | Reject | Cancel |
| [resources/views/portal/profile/show.blade.php:166](../resources/views/portal/profile/show.blade.php#L166) | automatic delete form | {{ __('ui.profile.remove_photo_title') }} | {{ __('ui.profile.remove_photo') }} | {{ __('ui.profile.remove_photo') }} | Cancel |
| [resources/views/public/application/success.blade.php:75](../resources/views/public/application/success.blade.php#L75) | declarative | Request application cancellation? | Send | Send | Cancel |
| [resources/views/registrar/applications/show.blade.php:454](../resources/views/registrar/applications/show.blade.php#L454) | declarative | Approve cancellation? | Approve | Approve | Cancel |
| [resources/views/registrar/applications/show.blade.php:460](../resources/views/registrar/applications/show.blade.php#L460) | declarative | Decline cancellation request? | Decline | Decline | Cancel |
| [resources/views/registrar/applications/show.blade.php:507](../resources/views/registrar/applications/show.blade.php#L507) | declarative | Start review? | Start | Start | Cancel |
| [resources/views/registrar/applications/show.blade.php:533](../resources/views/registrar/applications/show.blade.php#L533) | declarative | Approve application? | Approve | Approve | Cancel |
| [resources/views/registrar/applications/show.blade.php:625](../resources/views/registrar/applications/show.blade.php#L625) | declarative | Reject application? | Reject | Reject | Cancel |
| [resources/views/registrar/appointments/index.blade.php:406](../resources/views/registrar/appointments/index.blade.php#L406) | declarative | Confirm appointment? | Confirm | Confirm | Cancel |
| [resources/views/registrar/appointments/index.blade.php:479](../resources/views/registrar/appointments/index.blade.php#L479) | declarative | Mark appointment no-show? | Mark no-show | Mark no-show | Cancel |
| [resources/views/registrar/appointments/slots.blade.php:173](../resources/views/registrar/appointments/slots.blade.php#L173) | declarative | {{ ($slot->status ?? 'open') === 'open' ? 'Close appointment slot?' : 'Reopen appointment slot?' }} | {{ ($slot->status ?? 'open') === 'open' ? 'Close Slot' : 'Reopen Slot' }} | {{ ($slot->status ?? 'open') === 'open' ? 'Close' : 'Reopen' }} | Cancel |
| [resources/views/registrar/appointments/slots.blade.php:195](../resources/views/registrar/appointments/slots.blade.php#L195) | declarative | Delete appointment slot? | Delete Slot | Delete | Cancel |
| [resources/views/registrar/enrollments/_review-content.blade.php:205](../resources/views/registrar/enrollments/_review-content.blade.php#L205) | declarative | Return enrollment for subject replacement? | Return for replacement | Return | Cancel |
| [resources/views/registrar/enrollments/_review-content.blade.php:326](../resources/views/registrar/enrollments/_review-content.blade.php#L326) | declarative | Remove credited subject? | Remove Subject | Remove | Cancel |
| [resources/views/registrar/enrollments/_review-content.blade.php:430](../resources/views/registrar/enrollments/_review-content.blade.php#L430) | declarative | Promote to alumni? | Promote | Promote | Cancel |
| [resources/views/registrar/enrollments/_promotion-review.blade.php](../resources/views/registrar/enrollments/_promotion-review.blade.php) | declarative, selected year in DOM-text message | Promote to alumni? | Promote | Review promotion | Cancel |
| [resources/views/registrar/enrollments/_review-content.blade.php:492](../resources/views/registrar/enrollments/_review-content.blade.php#L492) | declarative | Approve enrollment? | Approve | Approve | Cancel |
| [resources/views/registrar/enrollments/_review-content.blade.php:512](../resources/views/registrar/enrollments/_review-content.blade.php#L512) | declarative | Reject paid enrollment? | Reject enrollment | Reject | Cancel |
| [resources/views/registrar/students/show.blade.php:72](../resources/views/registrar/students/show.blade.php#L72) | declarative | Send portal invitation? | Send | Send | Cancel |
| [resources/views/registrar/students/show.blade.php:77](../resources/views/registrar/students/show.blade.php#L77) | declarative | Revoke invitation? | Revoke | Revoke | Cancel |
| [resources/views/student/appointments/advising.blade.php:171](../resources/views/student/appointments/advising.blade.php#L171) | declarative | Cancel appointment? | Cancel appointment | Cancel appointment | Keep appointment |
| [resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php:83](../resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php#L83) | declarative | Log out? | Log Out | Log out | Cancel |
| [public/js/application-wizard.js:355](../public/js/application-wizard.js#L355) | programmatic | Submit application? | Submit | Submit | Cancel |
| [public/js/dashboard-avatar.js:53](../public/js/dashboard-avatar.js#L53) | programmatic | Use this profile photo? | Save photo | Save photo | Cancel |
| [public/js/dtc-app.js:198](../public/js/dtc-app.js#L198) | programmatic | Delete item? (overridable) | Delete (overridable) | Delete (overridable) | Cancel |
| [public/js/dtc-app.js:221](../public/js/dtc-app.js#L221) | programmatic | Confirm action? (overridable) | Confirm (overridable) | Confirm (overridable) | Cancel |
| [public/js/notifications.js:118](../public/js/notifications.js#L118) | programmatic | Delete notification | Delete | Delete | Cancel |
| [public/js/password-guidance.js:130](../public/js/password-guidance.js#L130) | programmatic | Reset user password? | Reset password | Reset | Cancel |

Inventory tool: node tests/browser/confirmation-inventory.cjs. JSON output is retained in storage/framework/testing/confirmation-standardization/inventory-after.json. The --before option uses saved pre-change snapshots. Static inventory does not establish route reachability; see the standardization report for browser scope and limitations.

December 4, 2026: removed the old document-appointment history and claiming templates and their payment/handover confirmations. Consultation confirmations continue to use the shared component. The current generated source inventory is `storage/framework/testing/confirmation-standardization/inventory-after.json`.

December 11 UI polish: examination booking approval, check-in and completion now describe their individual consequences. Result confirmations distinguish draft recording, verification, passing/failing release and revocation. Shared dialog markup, sizing and focus handling are unchanged.
