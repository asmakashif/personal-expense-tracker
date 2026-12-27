# Pennywise — Personal Expense Tracker

A responsive personal finance dashboard for tracking expenses, planning monthly budgets, and reviewing spending reports. The application stores real user and transaction data in MySQL and uses session-authenticated PHP APIs.

## Features

- Private account registration, sign-in, and sign-out using PHP sessions and password hashing.
- Expense create, read, update, and delete, with title, category, payment method, date, and description.
- Search, category/month filters, date/amount sorting, and pagination.
- Month-aware dashboard totals, transaction count, budget status, and a year-filtered monthly spending chart.
- Single monthly budget with utilization tracking and 80% / over-budget alerts.
- Monthly reports with category totals, average daily spending, previous-month comparison, trend and doughnut charts.
- CSV download and print-friendly reports.
- Responsive layouts for desktop, tablet, and mobile.
- Prepared SQL statements, ownership checks, input validation, and CSRF protection for state-changing API requests.

## Technology

- PHP 8.0+
- MySQL 8.0+ (or a compatible MariaDB version)
- HTML5, CSS3, and vanilla JavaScript
- PDO, Fetch API, and Chart.js
- Font Awesome icons

## Requirements

- XAMPP, or another local Apache/PHP/MySQL installation
- PHP PDO MySQL and mbstring extensions enabled
- Browser access to the internet for the Google Fonts, Font Awesome, and Chart.js CDNs

## XAMPP installation

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy this folder into `C:\xampp\htdocs\personal-expense-tracker`.
3. Open `http://localhost/phpmyadmin`, select **Import**, and import `database.sql`. The script creates the `personal_expense_tracker` database and its tables.
4. The default local connection uses host `127.0.0.1`, port `3306`, database `personal_expense_tracker`, user `root`, and an empty password.
5. To use different database credentials, set these environment variables for Apache before starting it:
   - `PET_DB_HOST`
   - `PET_DB_PORT`
   - `PET_DB_NAME`
   - `PET_DB_USER`
   - `PET_DB_PASSWORD`
6. Visit `http://localhost/personal-expense-tracker/`, select **Create an account**, and register. There is no shared default account; each person creates their own login.

The schema script creates missing tables; it does not migrate an older database structure. If you have an earlier database for this project, back it up and apply the schema changes with a proper migration before using it. Do not drop a database containing data you need.

## Local server alternative

From this directory, PHP's built-in server can serve the application:

```powershell
php -S 127.0.0.1:8000
```

Import the MySQL schema and configure the `PET_DB_*` variables in the server environment first. Then open `http://127.0.0.1:8000/`.

## Validation

Check PHP syntax from the project directory:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

For a manual end-to-end check, register a user, add/edit/delete expenses, filter and sort transactions, set a budget, review reports, download a CSV, and check the dashboard at desktop and mobile widths. A working MySQL service is required for application/API behavior.

## Production notes

Use HTTPS, a dedicated least-privilege MySQL user, secure session settings, regular backups, and request throttling before exposing this application publicly. The default blank-password MySQL setup is for local XAMPP development only.
