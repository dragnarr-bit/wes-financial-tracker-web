# Wes Budget — Specifications

## Overview

Wes is a personal budgeting web app for tracking income, spending, recurring bills, and savings goals. It provides a monthly dashboard that adapts to desktop and phone screens.

## Dashboard

- Select a month to review its activity.
- Show income, spending, fixed expenses, and left to spend.
- Scan a receipt image in the browser to suggest the total, date, and merchant text for Quick Add. Review the values before saving.
- Calculate left to spend as income minus expenses minus savings contributions dated in the selected month.
- Show spending by category and a six-month spending chart.
- Add income and expenses with a date, category, amount, and description or income source.
- Review, edit, and delete transactions.

## Budgets and goals

- Create, rename, reorder, and delete spending categories.
- Set monthly category limits and show progress and limit warnings.
- Exclude linked recurring-bill transactions from category-limit alerts.
- Track recurring bills such as rent and internet. Logging a bill marks it paid for the selected month.
- Show a warning when a recurring bill would exceed its category limit.
- Create savings goals and record dated contributions.

## Currency

- Support UAE dirhams (AED) and Philippine pesos (PHP).
- Convert displayed amounts and amount inputs when the user changes the currency selector; show an AED or PHP indicator inside each amount field.
- Convert new entries from the selected display currency to the budget currency before saving; keep stored amounts in the budget currency.
- Save the display currency with the user budget in MySQL and restore it after sign-in. Keep it separate from the budget currency used for stored amounts.
- Request reference rates from ExchangeRate-API and cache the result.
- Show the rate date and label the estimated fallback when the rate service is unavailable.
- Persist the selected display currency with the budget in MySQL and mirror it in browser storage; keep the cached exchange rate in the browser.

## Interface

- Provide light and dark themes with a shared browser preference.
- Use responsive layouts, larger touch controls, and pages for Overview, Plan, Activity, and Bills & Goals, with a desktop sidebar and phone bottom navigation.
- Place Quick add near the top of the phone dashboard.
- Show the greeting using the available first name.
- Provide Wes branding and home-screen icons through the web app manifest.

## Offline and installation

- Use `manifest.webmanifest` to provide the app name, standalone display mode, launch route, and home-screen icons.
- Register `service-worker.js` from the login and dashboard pages through `js/pwa.js`.
- Precache the offline fallback page and core same-origin styles, scripts, and branding assets.
- After the authenticated app is opened online, cache the static dashboard shell in a separate private browser cache. Do not cache authenticated PHP responses or `api.php` responses.
- For an offline navigation, serve the cached dashboard shell only when the browser has a previously stored authenticated marker; otherwise show `offline.html`.
- Keep offline budget changes in browser storage. On a browser `online` event, retry the existing MySQL connection and use the app's database conflict handling to reconcile changes.
- Login and MySQL API operations require a network connection. Receipt OCR loads Tesseract from a CDN and may be unavailable offline.
- Service workers require HTTPS or localhost; opening a local HTML file directly does not register the worker.

## Data and exports

- Store budget data locally in the browser and support MySQL-backed persistence when available.
- Sync budget changes to MySQL when connected, with browser storage as a local fallback.
- Offer XLSX downloads for previous months.
- CSV export is no longer shown.

## Project structure

- `index.html` — dashboard layout
- `login.html` — login page layout
- `css/styles.css` — dashboard styling
- `css/mobile.css` — responsive dashboard styling
- `css/login.css` — login styling
- `js/app.js` — dashboard interactions and calculations
- `js/currency.js` — currency conversion and rate handling
- `js/mobile-panels.js` — expandable phone sections
- `js/login-theme.js` — login theme preference
- `assets/branding/` — Wes logos and icons
- `database/` — database schema and budget data handling
- `manifest.webmanifest` — web app name, launch route, and icons
- `service-worker.js` and `offline.html` — offline app shell and fallback
- `js/pwa.js` — service worker registration

## Checks

- Switching currencies should leave stored budget amounts unchanged.
- New amounts entered in the displayed currency should be saved in the budget's stored currency.
- A contribution should affect left to spend only in its recorded month.
- Phone controls should remain usable without page-wide horizontal scrolling.
- Theme selection should remain consistent between login and dashboard in the same browser.