# Wes Budget — Specifications

## Overview

Wes is a personal budgeting web app for tracking income, spending, recurring bills, and savings goals. It provides a monthly dashboard that adapts to desktop and phone screens.

## Dashboard

- Select a month to review its activity.
- Show income, spending, fixed expenses, and left to spend.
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
- Convert displayed amounts when the user changes the currency selector.
- Keep saved amounts in their original stored currency and convert new entries back to that currency.
- Request reference rates from ExchangeRate-API and cache the result.
- Show the rate date and label the estimated fallback when the rate service is unavailable.
- The display preference and cached rate are stored in the current browser.

## Interface

- Provide light and dark themes with a shared browser preference.
- Use responsive layouts, larger touch controls, and expandable sections on phones.
- Place Quick add near the top of the phone dashboard.
- Show the greeting using the available first name.
- Provide Wes branding and home-screen icons through the web app manifest.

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
- `manifest.webmanifest` — web app name and icons

## Checks

- Switching currencies should leave stored budget amounts unchanged.
- New amounts entered in the displayed currency should be saved in the budget's stored currency.
- A contribution should affect left to spend only in its recorded month.
- Phone controls should remain usable without page-wide horizontal scrolling.
- Theme selection should remain consistent between login and dashboard in the same browser.