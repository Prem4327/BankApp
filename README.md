# BankCore - Bank Management System

A bank management project with two parts that share one MySQL database:

- **PHP web portal** for bank staff (customers, accounts, deposits, withdrawals, transfers)
- **Java Swing teller desktop app** (staff sign-in, account overview, deposit / withdraw / transfer)

The database was created, loaded and checked with **MySQL Workbench**. The web portal was run on **XAMPP** (Apache + MySQL).

## Features

- **Staff sign-in:** the web portal and the Java desktop app share one login.
- **Customers:** register with validation (age 18+, unique email, 10-digit phone).
- **Accounts:** open a savings or current account with an optional opening deposit. 12-digit account numbers are generated automatically.
- **Transactions:** deposit, withdraw and transfer, with a history per account.
- **Safety:**
  - Every money movement runs in a database transaction with row locks (`SELECT ... FOR UPDATE`).
  - The balance can never go negative (CHECK constraint).
  - Every form has a CSRF token.
  - Passwords are hashed with PBKDF2-SHA256.
- **Java teller desktop:** stat cards, account and transaction tables, and deposit / withdraw / transfer dialogs.

## Tech stack

| Layer    | Technology                                     |
|----------|------------------------------------------------|
| Database | MySQL / MariaDB (XAMPP), MySQL Workbench       |
| Backend  | PHP 8 (PDO, prepared statements)               |
| Frontend | HTML5, CSS3 (custom design system), Inter font |
| Desktop  | Java 17+, Swing, JDBC (MySQL Connector/J)      |
| Tools    | XAMPP, MySQL Workbench, Visual Studio Code     |

## Database tables

| Table          | Purpose                                                                      |
|----------------|------------------------------------------------------------------------------|
| `admins`       | Staff accounts for web and desktop sign-in                                   |
| `customers`    | Customer details: name, email, phone, address, date of birth                 |
| `accounts`     | Savings / current accounts with balance and status (active, frozen, closed)  |
| `transactions` | Every deposit, withdrawal, transfer-out and transfer-in, with `balance_after` |

The CHECK constraint on `accounts.balance` needs MySQL 8.0.16+ or MariaDB 10.2.1+. XAMPP's MariaDB is fine.

## Folder structure

```
bank_management/
├── config/
│   └── db.php                  database connection (PDO)
├── includes/
│   ├── auth.php                session, staff guard, CSRF, flash messages
│   ├── bank.php                money format, account numbers, transaction helper
│   ├── security.php            PBKDF2 password hashing (shared with Java)
│   ├── header.php              page head and navigation
│   └── footer.php              page footer
├── java/
│   └── BankCore.java           Java Swing teller desktop app
├── public/                     web root (open this in the browser)
│   ├── css/style.css           stylesheet
│   ├── index.php               entry point (goes to login or dashboard)
│   ├── setup.php               first-time staff account (delete after use)
│   ├── login.php / logout.php  staff sign-in and sign-out
│   ├── dashboard.php           bank overview
│   ├── customers.php           add and list customers
│   ├── accounts.php            open accounts and list them
│   ├── transaction.php         deposit, withdraw, transfer, history
│   └── add_admin.php           create more staff (not in the menu, see Step 5)
├── sql/
│   ├── schema.sql              create database and tables
│   ├── sample_data.sql         optional demo data (run once)
│   ├── workbench_checks.sql    reports, reconciliation and data-quality checks
│   └── reset_database.sql      drop the database (development only)
└── README.md
```

## Setup (step by step)

### Before you start

- XAMPP installed (Apache and MySQL)
- MySQL Workbench installed
- For the Java app only: JDK 17 or newer, and the MySQL Connector/J jar

This guide uses port **8080** for Apache. If yours runs on port 80, remove `:8080` from the URLs below.

### Step 1: Start XAMPP

1. Open the XAMPP Control Panel.
2. Click **Start** for **Apache** and **MySQL**. Both rows turn green.

### Step 2: Connect in MySQL Workbench

1. Open MySQL Workbench and click **+** next to *MySQL Connections*.
2. Fill in:
   - Connection name: anything, for example `BankCore Local`
   - Hostname: `127.0.0.1`
   - Port: `3306`
   - Username: `root`
   - Password: leave blank (XAMPP default)
3. Click **Test Connection**, then **OK**.
4. Double-click the new connection to open it.

### Step 3: Create the database (`schema.sql`)

1. Go to **File > Open SQL Script** and select `sql/schema.sql`.
2. Press **Ctrl + Shift + Enter** to run the whole script.
3. In the *Schemas* panel on the left, click the refresh icon. `bank_management` should appear with 4 tables: `admins`, `customers`, `accounts`, `transactions`.

### Step 4: Load sample data (optional, run once)

1. Go to **File > Open SQL Script** and select `sql/sample_data.sql`.
2. Press **Ctrl + Shift + Enter**.

The sample data adds 3 customers, 4 accounts and 8 transaction rows. Running it a second time fails on duplicate emails and account numbers. To start again, see [Reset](#reset-development-only).

The sample data does not create a staff login. You create that in Step 7.

### Step 5: Optional, only if you use `add_admin.php`

`add_admin.php` saves an email address for each new staff member, but `schema.sql` does not create an `email` column in `admins`. Without this column, that page fails with an SQL error. Run this once in Workbench, with the cursor on the first line and **Ctrl + Enter**:

```sql
USE bank_management;
ALTER TABLE admins ADD COLUMN email VARCHAR(150) NULL UNIQUE AFTER full_name;
```

If you see `Duplicate column name 'email'`, the column already exists and you can skip this step.

### Step 6: Copy the project into htdocs

Copy the `bank_management` folder to `C:\xampp\htdocs\`. The result should be `C:\xampp\htdocs\bank_management\public\login.php`.

If you keep the folder inside a subfolder of htdocs (for example `htdocs\BankApp\bank_management\...`), add that path to every URL below.

### Step 7: Create the first staff account

1. Open `http://localhost:8080/bank_management/public/setup.php`.
2. Fill in:
   - Username: 3 to 50 characters, letters, numbers, `.` or `_`
   - Full name
   - Password: at least 8 characters
   - Confirm password
3. Click **Create staff account**.

The setup page closes automatically once one staff account exists.

### Step 8: Delete `setup.php`

Delete `public/setup.php` from the project folder.

### Step 9: Sign in and use the web portal

1. Open `http://localhost:8080/bank_management/public/login.php` and sign in with the account from Step 7.
2. Typical flow:
   1. **Customers:** add a customer (name, email, 10-digit phone, address, date of birth). The customer must be 18 or older.
   2. **Accounts:** choose the customer and the account type, enter an opening deposit, and click **Open account**. The opening deposit field must have a value, so enter `0` if there is no deposit.
   3. **Accounts > Transactions** on an account: choose **Deposit**, **Withdraw** or **Transfer**, enter the amount, and click **Submit**. For a transfer, also enter the 12-digit destination account number.
3. **Dashboard** shows the totals and the 8 most recent transactions.

### Step 10: Java teller desktop (optional)

1. Check that Java is installed: `java -version` should show 17 or newer.
2. Download MySQL Connector/J from `https://dev.mysql.com/downloads/connector/j/` and put the jar in the `java` folder.
3. Open a terminal in the `java` folder and run:

   Windows (Command Prompt):
   ```
   javac -encoding UTF-8 -cp ".;mysql-connector-j-x.x.x.jar" BankCore.java
   java  -cp ".;mysql-connector-j-x.x.x.jar" BankCore
   ```

   macOS / Linux: replace each `;` in the classpath with `:`.

4. Sign in with the same staff username and password as the web portal.

The Java app connects to `127.0.0.1:3306` as `root` with a blank password. If you change these, edit `DB_URL`, `DB_USER` and `DB_PASS` at the top of `BankCore.java`, and also edit `config/db.php`.

The Java app handles viewing accounts, deposits, withdrawals and transfers. It does not add customers or open accounts. Use the web portal for those.

### Optional: VS Code

Open the `bank_management` folder. Recommended extensions: **Extension Pack for Java** (Microsoft) and **PHP Intelephense**.

## Checking the data in MySQL Workbench

`sql/workbench_checks.sql` contains 10 sections. Run section 1 first, because it creates two views. For the other sections, put the cursor inside one query and press **Ctrl + Enter**.

| #     | What it shows                                                | What to expect                                    |
|-------|--------------------------------------------------------------|---------------------------------------------------|
| 1     | Creates the views `v_account_overview` and `v_transaction_ledger` | Views appear under *Schemas > bank_management > Views* |
| 2     | All accounts                                                 | One row per account                               |
| 3     | Full ledger, latest first                                    | One row per transaction                           |
| 4     | Ledger of one account                                        | Change `@acc` in the `SET` line, then run `SET` and `SELECT` again |
| 5     | Reconciliation: stored balance vs last ledger balance        | `matches` = 1 on every row                        |
| 6     | Transfer integrity: money sent vs money received             | `balanced` = 1                                    |
| 7     | Bank totals: customers, active accounts, total deposits      | Totals                                            |
| 8     | Money movement per day and type                              | Totals per day                                    |
| 9     | Data quality: negative balances, customers with no account   | No rows returned                                  |
| 10    | Top 5 biggest transactions                                   | 5 rows                                            |

If section 5 shows `matches` = 0 for any account, or section 6 shows `balanced` = 0, the data has been changed outside the web portal or the Java app.

## Reset (development only)

Use this only to start from scratch. It deletes all customers, accounts, transactions and staff.

1. Open `sql/reset_database.sql` and press **Ctrl + Shift + Enter**.
2. Open `sql/schema.sql` and press **Ctrl + Shift + Enter**.
3. Optional: open `sql/sample_data.sql` and press **Ctrl + Shift + Enter**.
4. The staff table is also deleted, so you need a new staff account. Copy `setup.php` back into `public/`, create the account from Step 7, and delete `setup.php` again.

## Troubleshooting

| Message or problem | Cause and fix |
|--------------------|---------------|
| `Database is unavailable. Please make sure MySQL is running in XAMPP.` | MySQL is not started, or the settings in `config/db.php` do not match your MySQL login. |
| `Setup is already completed...` | A staff account already exists. Sign in at `login.php`. |
| `Your form has expired...` (HTTP 419) | The page was open too long or the session ended. Refresh the page and submit again. |
| `Incorrect username or password.` | Check the username and password from Step 7. |
| `This account is not active, so transactions are blocked.` | The account is frozen or closed. See the SQL in Known limitations. |
| `Insufficient balance...` | The source account does not have enough money. |
| `Both accounts must be active to transfer money.` | The destination account is frozen or closed. |
| Java: `MySQL driver not found` | The Connector/J jar is not in the `-cp` part of the command. |
| Java: `Database connection failed` | MySQL is not running, or `DB_PASS` in `BankCore.java` does not match your MySQL password. |
| SQL error about unknown column `email` on `add_admin.php` | Run Step 5. |
| `Customer could not be saved` or `Account could not be opened` | Check the Apache error log at `C:\xampp\apache\logs\error.log`. |

## Security notes

- Passwords are stored as PBKDF2-SHA256 hashes, never in plain text.
- All SQL uses prepared statements (PDO in PHP, JDBC in Java).
- Every POST form has a CSRF token.
- The session ID is regenerated on login.
- Transfers lock both accounts in ID order, so two transfers at the same time cannot deadlock.
- The XAMPP defaults (`root` with a blank password) are for local development only. Change them before using this anywhere else.

## Known limitations

- Customers and accounts can be added but not edited or deleted.
- Account freeze and close are shown as read-only in the web portal. Change them with SQL in Workbench:
  ```sql
  UPDATE accounts SET status = 'frozen' WHERE account_number = '100000000004';
  UPDATE accounts SET status = 'active' WHERE account_number = '100000000004';
  ```
- `add_admin.php` is not linked in the menu. Open it directly at `public/add_admin.php`, and complete Step 5 first.
- The Java desktop app does not add customers or open accounts.
- There are no email or SMS notifications.
