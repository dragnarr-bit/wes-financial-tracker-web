# Wes

A personal budget app with a local browser mode and an optional XAMPP MySQL backend.

Live app: [wes.42web.io](https://wes.42web.io). It is intended for personal use.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/Wes/setup.php` and select **Set up database**.
3. Open `http://localhost/Wes/` to use Wes. The header shows **MySQL connected** when database saving is active.

The default connection settings are in `database/config.php`. Update them if your local MySQL installation uses different settings. Setup creates the `wes_budget` database and its tables using `database/schema.sql`.

Changes to transactions, categories, recurring bills, savings goals, contributions, and currency preferences are saved automatically to MySQL. The selected display currency controls the amount you enter for expenses and income, and each amount field shows an AED or PHP indicator. Wes converts entries to the budget currency for storage. The currency preference is saved with your budget and restored when you sign in. Browser storage keeps a local copy. If another window changes the database, syncing pauses and the app asks you to choose which copy to use when you reconnect.

## Offline and installable app

Wes is an installable Progressive Web App (PWA). Open the signed-in app while online once so the service worker can cache its dashboard shell, styles, scripts, and branding. After that, a supported browser can open the cached dashboard while offline. Use the browser's **Install app** or **Add to Home Screen** option to create an app shortcut.

Offline budget edits are kept in this browser's local storage. When the network returns, Wes retries its MySQL connection and can sync those changes using the app's existing database conflict flow. Login and MySQL requests require a network connection; the service worker does not cache PHP or API responses. Receipt scanning uses an external OCR library and may require internet access.

Service workers work on HTTPS (including the live site) and localhost. Opening `index.html` directly from a folder does not enable PWA or MySQL features.

## Budget storage

Wes saves changes in browser storage and syncs them to MySQL when connected. Existing browser budgets can be selected during the first database connection.

## Files

- `index.html` and `index.php` — app entry points
- `js/app.js` and `css/styles.css` — app behavior and styling
- `database/` — connection settings, schema, and database operations
- `api.php` and `setup.php` — database endpoint and setup page
- `manifest.webmanifest`, `service-worker.js`, `js/pwa.js`, and `offline.html` — PWA install metadata, offline caching, registration, and fallback page
- `assets/branding/` — toucan icon and wordmark
- XLSX exports download through the browser.

The **Wes App Window** shortcut in the XAMPP folder opens the local web address in an app window. Start Apache first. XLSX exports download through the browser.

## Direct opening

Opening `index.html` directly uses browser storage. MySQL is available when the app is served through XAMPP.

## Brand assets

`assets/branding/` contains the toucan app icon, outlined Wes wordmark, combined lockups, light and dark variants, a Windows icon, and a preview. The wordmark uses Nunito ExtraBold, distributed under the included license.



## Personal budget ownership

`wb_users` stores user records. Each `wb_budgets` row belongs to a user through `user_id`. Categories, transactions, bills, goals and contributions belong to a budget through `budget_id`. Contributions also link to their goal. The existing budget is assigned to the default Wes user. The app currently opens that default budget. Account selection and login are not connected.


## Features

- Monthly income, spending, fixed expenses, and left-to-spend totals
- Category limits, spending charts, and budget warnings
- Recurring bills and dated savings contributions
- AED and PHP display conversion with a cached reference rate
- Responsive dashboard pages with a desktop sidebar and phone bottom navigation, plus light and dark themes
- Installable PWA with a cached dashboard shell for offline use after a signed-in online visit
- Receipt photo scanning in Quick Add, with in-browser OCR suggestions
- XLSX exports for previous months

## Documentation

See [specs.md](specs.md) for calculations, data behavior, project structure, and checks.