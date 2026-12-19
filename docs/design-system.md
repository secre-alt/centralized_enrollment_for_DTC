# DTC EMS design system inventory

This inventory describes the current source architecture and the measured public-page results. It does not certify all portal roles.

## Foundations found

| Area                  | Existing implementation                                                                                                                                 |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Main theme stylesheet | `public/css/dtc-theme.css`                                                                                                                              |
| Brand primary         | `--dtc-primary: #0F4CDB`                                                                                                                                |
| Accent                | `--dtc-accent: #FFC72C`                                                                                                                                 |
| Light surfaces        | `--dtc-bg: #F5F7FA`, `--dtc-surface: #FFFFFF`, `--dtc-surface-soft: #F8FAFC`                                                                            |
| Text and borders      | `--dtc-text: #1E293B`, secondary `#526174`, muted `#66758A`, border `#E2E8F0`                                                                           |
| Semantic colors       | success `#16A34A`, warning `#D97706`, danger `#DC2626`                                                                                                  |
| Shape and effects     | 8/10/12/16px radius tokens, two shadows, 160ms transition token                                                                                         |
| Typography            | Poppins in public DTC UI; AdminLTE configuration also permits Source Sans Pro                                                                           |
| Icons                 | Lucide `data-lucide`; Font Awesome assets remain installed with AdminLTE                                                                                |
| Authenticated shell   | `resources/views/vendor/adminlte/master.blade.php`, `adminlte::page`                                                                                    |
| Public shell          | `resources/views/layouts/public.blade.php` and `resources/views/auth/welcome.blade.php`                                                                 |
| Theme state           | `public/js/auth-theme.js`, `dtc-ems-theme` storage key, `dtc-dark` class                                                                                |
| Shared components     | `resources/views/components/dtc/` (page header, stat card, status badge, empty state, toast, confirm modal, student welcome, avatar, password guidance) |

## Theme and rendered evidence

The dark theme is primarily implemented in `public/css/dtc-theme.css`, with public-specific selectors in `welcome.css`, `public-navbar.css`, and `signin-modal.css`. The 60-render public matrix (six routes, five viewports, light/dark) verified expected theme state and zero horizontal overflow. Axe contrast findings decreased from 48 repeated instances at baseline to zero after targeted changes in the sampled public matrix. This does not measure role layouts.

Poppins and Lucide load remotely in the public shell; Bootstrap CSS also loads from jsDelivr. The browser environment denied those requests, so screenshots use font fallback and may lack icons/framework styles. AdminLTE Source Sans Pro and Font Awesome appearance were not browser verified.

## Adoption status and architecture limits

Shared GET list forms using `dtc-fl` or `ph-filters` apply dropdown and committed field changes automatically through `public/js/dtc-filters.js`. Rapid changes are combined, invalid/reversed dates wait, pagination resets while preserving `per_page`, and back navigation restores the rendered filter values. Apply/Sort buttons are hidden only when JavaScript initializes, retaining the manual fallback. Use `data-dtc-filter-submit` for an external submit button associated with a filter form. Existing AJAX forms declare `data-dtc-filter-live` so the shared handler does not submit twice; Payment Reports retains its separate custom-range handling. Collection-backed row limits stay local, and POST/edit forms are excluded.

Filter verification: `php tests/browser/render-auto-filters.php` renders 14 current Blade filter forms with in-memory options. `node tests/browser/auto-filters.cjs` checks 84 archived-shell fixtures at 320/768/1440px in both themes, 48 dropdowns, the existing Users/Applications AJAX blocks with controlled responses, date ordering, combined changes, duplicate prevention, back navigation, moved row limits, pagination reset, POST isolation and 14 no-JavaScript fallbacks. Ten focused JavaScript tests pass. The wider JavaScript run has 103 passes and seven failures in unchanged enrollment restoration and timetable-review tests (the latter lack `location` in their fixture). This is not live authenticated or cross-role acceptance; no database tests or operational writes were needed for these filter changes.

Document and consultation lists share `public/css/record-lists.css`, loaded after their workflow styles. Reuse `dtc-record-header` with `dtc-page-header`, `dtc-record-tabs` for staff status links, `dtc-record-results` for result counts, and `dtc-record-history` for requester cards. Headings, 44px actions, status badges, 16/24px spacing and card borders follow the same pattern. Staff document and appointment tables use record cards below 1280px. Document payment/collection information and appointment scheduling actions retain their existing workflow behavior; no new filtering or sorting capability is implied.

The `render-record-lists.php` fixture renders the four current Blade lists with in-memory records. `record-list-consistency.cjs` places them in an archived portal shell with current assets, checking mobile/tablet/desktop in both themes, headers, staff tabs, shared badges, overflow and final-action footer clearance. Contact settings are excluded to avoid database access. This is layout evidence, not authenticated Student/Alumni/Registrar/Admin acceptance.

Action labels describe the next step: use an ellipsis when opening a reason panel, “Review rejection” before a final confirmation, and “Reject” only on that confirmation. Use “Record cash payment” for recording received cash and “Promote to alumni” for the promotion action. Place Cancel before the primary action; preserve meaningful alternatives such as Keep appointment. Cropping prepares a photo rather than saving the profile; explain the remaining save step and give icon-only rotation buttons accessible names.

Modal action groups use equal-width columns in the shared theme, including direct buttons and buttons wrapped in forms. Actions have a 44px minimum height, consistent padding/type, and matching heights when labels wrap. Below 360px they stack at full width. Keep action labels concise (Confirm, Reject, Cancel, Save); explain the consequence in the dialog body. The shared confirmation component continues to own its separate equal-column layout.

Buttons use the global `dtc-button-finish` cascade layer in `public/css/dtc-theme.css`: native buttons, submit/reset/button inputs, `.btn`, `.dtc-btn` and `[role="button"]` have no box shadow in any state. Important layered declarations prevent later page styles from restoring glows. Future action links should reuse `.btn` or `.dtc-btn`; use `role="button"` only for actual button behavior. Keyboard focus uses a shared token-based outline; confirmation dialogs retain their own shared focus treatment. Do not add page-specific button shadows.

Tokens/components exist, but source presence does not establish consistent use. Authenticated screens and role-specific theme overrides were not rendered, so cross-role token adoption and component consistency remain unmeasured. Page-specific styles remain in place; no broad consolidation was attempted without role coverage and ownership evidence.

## Evidence files

- Baseline: `docs/ui-ux-evidence/baseline/` (60 PNG screenshots and axe-enabled `results.json`).
- After targeted public fixes: `docs/ui-ux-evidence/after-final/` (60 PNG screenshots and axe node-level evidence).
- The carousel arrow stacking issue found at 768�1024 was corrected and the full matrix reports zero axe violations.

## Latest evidence

The 60 screenshots in docs/ui-ux-evidence/final/ reflect the corrected carousel stacking order. The 120 screenshots in baseline and intermediate evidence were retained.
