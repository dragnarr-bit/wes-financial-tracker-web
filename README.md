# Wes

A personal budget app with a local browser mode and an optional XAMPP MySQL backend.

Live app: [wes.42web.io](https://wes.42web.io). It is intended for personal use.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/Wes/setup.php` and select **Set up database**.
3. Open `http://localhost/Wes/` to use Wes. The header shows **MySQL connected** when database saving is active.

The default connection settings are in `database/config.php`. Update them if your local MySQL installation uses different settings. Setup creates the `wes_budget` database and its tables using `database/schema.sql`.

Changes to transactions, categories, recurring bills, savings goals, contributions, and currency are saved automatically to MySQL. Browser storage keeps a local copy. If another window changes the database, syncing pauses and the app asks you to choose which copy to use when you reconnect.

## Budget storage

Wes saves changes in browser storage and syncs them to MySQL when connected. Existing browser budgets can be selected during the first database connection.

## Files

- `index.html` and `index.php` — app entry points
- `js/app.js` and `css/styles.css` — app behavior and styling
- `database/` — connection settings, schema, and database operations
- `api.php` and `setup.php` — database endpoint and setup page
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
- Responsive phone layouts and light and dark themes
- XLSX exports for previous months

## Documentation

See [specs.md](specs.md) for calculations, data behavior, project structure, and checks.