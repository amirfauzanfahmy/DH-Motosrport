# UI/UX and Accessibility Audit

## Scope reviewed

The review covered the public pages, shared layout components, customer area, administrator area, Google Places search flow, internal workshop booking flow, forms, tables, feedback states, responsive navigation, JavaScript interactions, authentication redirects, CSRF-protected actions and the current database-backed features.

## Main problems found

1. **Inconsistent page structure** — several pages used different title, card, table and action layouts, which made the system feel like separate screens rather than one product.
2. **Weak mobile behaviour** — search filters, sidebars, action groups and wide tables needed clearer small-screen behaviour.
3. **Missing or unclear form guidance** — some search/filter fields did not have visible labels, validation summaries were inconsistent and card-payment fields did not react to the selected payment method.
4. **Limited feedback** — asynchronous service/slot loading, duplicate submissions, empty results and API failures needed clearer states.
5. **Accessibility gaps** — icon-only actions, table headings, focus treatment, landmarks, skip navigation and live feedback were inconsistent.
6. **Dashboard noise** — customer and administrator dashboards did not always prioritise the items requiring attention.
7. **Misleading presentation risks** — live Google results and database-managed workshops needed clearer distinction, and appointment requests needed to state that confirmation comes from the independent workshop.
8. **Role-flow friction** — authentication redirects needed to return customers to the intended appointment flow without sending administrators into customer-only pages.

## Improvements completed

- Added a reusable automotive design system using DH Motorsport red, gold, dark navy, white and soft grey.
- Standardised page headings, breadcrumbs, cards, forms, status badges, tables, empty states, alerts and action groups.
- Added a skip link, semantic main landmark, clearer heading order, accessible flash messages and visible keyboard focus indicators.
- Improved public navigation, customer navigation and administrator navigation for desktop and mobile.
- Kept public search limited to **Location, Service and Priority**.
- Improved the homepage hero, three-field search, current-location feedback, benefits and how-it-works explanation.
- Reworked live Google result cards, mobile filters, sorting, comparison selection, attribution, API-disabled state, API-error state and no-result state.
- Improved login, registration, profile, vehicle, booking, payment, review, subscription and workshop administration forms.
- Preserved entered values after validation failures on the main customer forms.
- Added safe duplicate-submit prevention and loading feedback.
- Reworked internal booking service/slot loading to restore selected values and announce failures clearly.
- Added card-payment field visibility and validation based on the selected payment method.
- Improved customer dashboards, booking details, payment history, review eligibility and useful empty states.
- Improved administrator attention metrics, tables, review moderation, availability management, reports and status actions.
- Added accessible labels to previously unlabeled administration filters.
- Added accessible names to icon actions and captions/headers to important tables.
- Added reduced-motion support and responsive rules for approximately 360px through large desktop widths.
- Kept Google Places API keys server-side and retained Google attribution.

## Design principles retained

- Lightweight Bootstrap and vanilla JavaScript only.
- No change to the framework or URL structure.
- No invented workshop data, ratings, prices or confirmed availability.
- No removal of role checks, ownership checks, CSRF protection, output escaping or prepared PDO statements.
- No database schema change for this UI/UX update.
