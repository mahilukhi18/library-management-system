# BlueShelf Library Management System

A responsive PHP/MySQL library management website with an admin dashboard, book and student catalogs, and transactional book loans. It uses PHP sessions and MySQLi prepared statements and is designed for InfinityFree shared hosting.

## Project structure

```text
.
├── .htaccess
├── .github/
│   └── workflows/
│       └── deploy.yml
├── add_book.php
├── add_student.php
├── books.php
├── dashboard.php
├── database.sql
├── db.php
├── delete_book.php
├── delete_student.php
├── edit_book.php
├── edit_student.php
├── edit_student.php
├── index.html
├── index.php
├── issue_book.php
├── login.php
├── logout.php
├── register.php
├── return_book.php
├── search.php
├── students.php
├── style.css
└── script.js
```

## Features

- First-admin-only registration; subsequent signups are closed.
- Password hashing and verification, session ID renewal on login, and session logout.
- Dashboard summary cards, recent loan activity, and quick links.
- Searchable book and student catalogs with add, view, edit, and delete operations.
- Book issue and return are handled in database transactions, with row locking and live available-copy updates.
- Loan history prevents deleting its book or student, preserving valid historical relationships.
- Form validation, CSRF tokens, escaped output, status messages, and error logging.
- Responsive layouts for phones, tablets, and desktops.

## 1. Create the InfinityFree database

1. Sign in to the InfinityFree client area and open your hosting account's **Control Panel**.
2. Open **MySQL Databases** and create a database. InfinityFree will show the complete database name, username, password, and MySQL hostname. The database name and username may include an account prefix; use the values exactly as displayed.
3. Open **phpMyAdmin** from the hosting control panel and select the new database in the left sidebar.
4. Choose **Import**, select the repository's `database.sql`, and start the import. The import creates the required library tables plus a small setup-lock table; it does not create an account or pre-populate demo records.
5. In `db.php`, replace the four placeholder constants at the top with the exact hosting values:

   ```php
   const DB_HOST = 'the-hostname-from-the-control-panel';
   const DB_USER = 'the-database-username';
   const DB_PASSWORD = 'the-database-password';
   const DB_NAME = 'the-complete-database-name';
   ```

   Do not use `localhost` unless InfinityFree explicitly lists it as your account's MySQL hostname. Do not commit real database credentials to a public GitHub repository. If the repository is public, configure the live credentials after deployment with InfinityFree's File Manager or FTP, or keep the production configuration in a private repository.

## 2. Upload the repository to GitHub

1. Create a GitHub repository. Make it private if the project contains your hosting configuration.
2. From VS Code, open this project folder and use **Terminal → New Terminal**. If the folder is not already a Git repository, run these commands, replacing the URL with your repository's HTTPS URL:

   ```text
   git init
   git add .
   git commit -m "Add BlueShelf library website"
   git branch -M main
   git remote add origin https://github.com/YOUR-ACCOUNT/YOUR-REPOSITORY.git
   git push -u origin main
   ```

   If the repository already exists locally, add the files and commit them, then push the `main` branch. Do not commit passwords, database backups containing real data, or `.env` files.
3. Confirm that `.github/workflows/deploy.yml` is present in the pushed `main` branch. GitHub Actions is enabled by default for most repositories.

## 3. Configure automatic FTP deployment

1. In InfinityFree's control panel, open **FTP Accounts** (or the FTP details shown for your hosting account). Note the FTP hostname/server, username, password, and port. The FTP hostname is account-specific; it is not necessarily the MySQL hostname.
2. In the GitHub repository, open **Settings → Secrets and variables → Actions → New repository secret**. Create all three secrets:

   | Secret name | Value |
   | --- | --- |
   | `FTP_SERVER` | FTP hostname shown in your InfinityFree hosting panel, without `ftp://` |
   | `FTP_USERNAME` | FTP account username shown in the hosting panel |
   | `FTP_PASSWORD` | FTP account password |

3. The workflow deploys on pushes to `main` and can also be started from **Actions → Deploy to InfinityFree → Run workflow**.
4. The FTP target is `/htdocs/`, InfinityFree's website document root. The workflow excludes Git metadata, the GitHub workflow files, and this README. It does not delete unrelated remote files.
5. In **Actions**, open the latest workflow run to confirm that the upload succeeded. If it fails, verify the FTP secrets, FTP access status, port, and destination directory against the control panel.

**Note:** FTP deployment transfers files as stored in Git; it cannot safely substitute database credentials from GitHub secrets into `db.php`. Do not put real credentials in a public repository. For a public repository, upload a production-configured `db.php` separately after each deployment, or make the repository private.

## 4. Run locally

1. Install a local PHP distribution that includes PHP 7.4+ and the `mysqli` extension (for example, XAMPP). Start Apache and MySQL.
2. Create a local MySQL database using phpMyAdmin and import `database.sql`.
3. Set the `DB_HOST`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME` constants in `db.php` to your **local** database values for local testing. Change them back to the InfinityFree values before production upload. Never upload local database credentials as the live configuration.
4. Open `http://localhost/libaray-management-system/` (or the local URL matching your folder name). `.htaccess` selects `index.php` as the main homepage; `index.html` is also available directly as a static welcome page.
5. Choose **Set up your library** to create the first admin as soon as the site is online. Registration closes automatically once the first admin exists. Sign in to add books and students, then issue and return books from **Issue / return**.

If PHP's environment variable `APP_ENV` is set to `development`, database connection errors are logged and a useful, credential-free troubleshooting message is shown. On hosting, leave it unset so detailed server errors are not displayed to visitors; PHP errors continue to be logged by the host.

## 5. First-use checklist

- Confirm the home page, admin registration, and login.
- Add a book with multiple copies and a student.
- Issue a copy; check that the available count decreases and the loan appears in the active list.
- Return it; check that the count increases and the loan history says Returned.
- Confirm that an unavailable book cannot be issued and that book/student records with loan history cannot be deleted.
- Sign out, then confirm protected pages redirect to the sign-in page.

## Operational notes

- There is intentionally no default admin password. Register the first admin through the website after database setup.
- Keep PHP's `mysqli` extension enabled. The application targets common PHP 7.4+ and MySQL/MariaDB shared-hosting features and does not require Composer, Node.js, shell access, or database triggers.
- The SQL import script drops and recreates the application tables. Import it only into a new/empty application database; re-importing it deletes existing library data.
- Back up the database before making schema changes or re-importing the SQL.
