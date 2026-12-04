# iWorks product workspace: UI audit and design decisions

## Problems identified
- The customer sidebar, mobile bottom navigation, Home and app switcher competed for the same destinations.
- Individual Invoice features were presented as independent products.
- Promotional cards, business records and repeated headings crowded the home and Business Hub.
- Legacy desktop navigation consumed the mobile workspace and hid invoice tabs at desktop widths.
- Account and supplier billing were visually mixed with business operations.
- The previous 15-icon grid used excessive vertical space and did not scale semantically.

## Corrections
- A customer-only header with Home, notifications, app switcher and account menu. Admin and student shells unchanged.
- Single product catalogue reused by Home and app switcher. Business Hub, Invoice, Services are the initial products.
- Invoice owns its estimates, customers, statements, items, recurring invoices, branding and reminders. One local navigation: expanded desktop, disclosure mobile.
- Business Hub owns company management, identity verification and compliance. Retain the contextual link from a company to its invoice workspace.
- Services owns professional-service ordering, business-launch bundles and My orders. Account menu owns profile, iWorks billing, support and sign out.
- Remove redundant global footer from the customer shell; the main website remains accessible through the account menu.
- Lightweight original SVG artwork; compact three-column app grid; no added external graphic libraries.
- Map old favorite feature IDs to their parent product; keep favorites local to the same account/browser.
- No changes to permissions, payments, billing, subscriptions, verified-company data or service-order logic.

## Future products
Finance is a separate planned application, not a clickable placeholder. Add it when its transaction, reporting and entitlement model is implemented. A single entrepreneur subscription is the product direction, not an activated billing change. Define plan entitlements and pricing before charging customers.

## Acceptance checks
Real customer templates: 320, 390, 768, 1024, 1440 widths; three distinct destinations; no global sidebar/bottom bar; accessible notification/account/app controls; favorite persistence; service catalogue and orders preserved; local Invoice navigation and mobile editor; deployment dry-run, backup and rollback. Authenticated production and physical-device tests remain separate.

## Mobile audit follow-up
- Preserve the branded entry splash (short, non-blocking, once per tab; reduced motion respected).
- Center the original iWorks mark; nine-dot menu on the left, notifications and account on the right.
- Retain the compact Sales & Payments tool grid inside Business Hub for eligible users. Show one early-access message otherwise, not individual padlocks.
- Collapse Add business by default; keep the existing validated form and verified-company status.
- Bound native invoice dialogs, template previews and account/launcher popovers within the viewport. Keep close/save controls reachable and confine necessary scrolling to dialog content or tables.
- Remove redundant purchase CTA from iWorks billing, recent-services duplication from Services and repeated Invoice section headings.
- Existing entitlement checks, payment/financial data and support/profile pages are unchanged.
