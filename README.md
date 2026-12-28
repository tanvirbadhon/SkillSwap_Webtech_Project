# SkillSwap

SkillSwap is a Web Technologies course project for browsing skills, requesting sessions, and leaving reviews. The project uses PHP, MariaDB, HTML, CSS, and JavaScript. It follows an MVC structure with plain PHP functions and uses Ajax for search and form submissions.

## Run locally

1. Start Apache and MySQL in XAMPP. Use PHP 8.2 or later with the mysqli and mbstring extensions enabled.
2. Copy the `SkillSwap` folder into XAMPP's `htdocs` directory.
3. Import the supplied `skillswap.sql` file using phpMyAdmin. It creates the five tables in the `skillswap` database. Keep the SQL file outside the web directory.
4. Open [SkillSwap on localhost](http://localhost/SkillSwap/index.php). Sign up with two test accounts to try the teacher and learner workflow.
5. To try the admin dashboard locally, create a separate test account. In phpMyAdmin, set that account's `role` to `admin` in the `users` table, then sign out and sign in again.

The default database settings match local XAMPP and can be overridden with the `SKILLSWAP_DB_HOST`, `SKILLSWAP_DB_PORT`, `SKILLSWAP_DB_NAME`, `SKILLSWAP_DB_USER`, and `SKILLSWAP_DB_PASSWORD` environment variables.

## Project structure

- `index.php` receives page and Ajax requests.
- `controllers/` checks input, routes requests, and chooses views.
- `models/` queries MariaDB and handles booking and payment rules.
- `views/` renders the pages and Browse results.
- `assets/` holds the stylesheet and browser scripts.

## Booking and payment

A teacher posts a free or paid listing. A learner requests a date and time. After the teacher accepts a paid booking, the learner can submit a simulated payment using bKash, Nagad, or bank transfer. The admin reviews the payment before the paid session can be marked complete. The learner can review a completed session.

Payments use test mode and do not transfer money. The database export contains the table structure without user records or application data.
