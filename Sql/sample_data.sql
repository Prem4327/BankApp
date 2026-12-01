-- sql/sample_data.sql
-- Sample customers, accounts and transactions for testing in MySQL Workbench.
--
-- RUN ORDER: schema.sql first, then this file (ONCE).
-- Running it twice fails on duplicate emails / account numbers.
-- To start over: reset_database.sql, schema.sql, then this file.
--
-- The staff login is NOT created here (password hashing is done by the
-- browser page public/setup.php). Create the first staff account there.
--
-- Ledger check: every account's balance equals its last balance_after,
-- and total transfer_out equals total transfer_in. See workbench_checks.sql.

USE bank_management;

-- ---------- Customers ----------
INSERT INTO customers (full_name, email, phone, address, date_of_birth) VALUES
('Anand Raj',      'anand.raj@example.com',     '9876500001', '12 Lake View Road, Chennai',   '1995-06-15'),
('Meena Lakshmi',  'meena.lakshmi@example.com', '9876500002', '45 Temple Street, Madurai',    '1992-11-03'),
('Karthik Selvam', 'karthik.s@example.com',     '9876500003', '7 Green Park, Coimbatore',     '1998-02-21');

-- ---------- Accounts (balance = final balance after all transactions below) ----------
INSERT INTO accounts (account_number, customer_id, account_type, balance, status) VALUES
('100000000001', (SELECT id FROM customers WHERE email = 'anand.raj@example.com'),     'savings', 18000.00, 'active'),
('100000000002', (SELECT id FROM customers WHERE email = 'anand.raj@example.com'),     'current', 11500.00, 'active'),
('100000000003', (SELECT id FROM customers WHERE email = 'meena.lakshmi@example.com'), 'savings',  8000.00, 'active'),
('100000000004', (SELECT id FROM customers WHERE email = 'karthik.s@example.com'),     'savings',     0.00, 'frozen');

-- ---------- Transactions (in chronological order) ----------
INSERT INTO transactions (account_id, related_account_id, type, amount, balance_after, description, created_at) VALUES
-- 1. Anand savings: opening deposit
((SELECT id FROM accounts WHERE account_number = '100000000001'), NULL,
 'deposit', 25000.00, 25000.00, 'Opening deposit', NOW() - INTERVAL 10 DAY),

-- 2. Anand current: opening deposit
((SELECT id FROM accounts WHERE account_number = '100000000002'), NULL,
 'deposit', 10000.00, 10000.00, 'Opening deposit', NOW() - INTERVAL 10 DAY),

-- 3. Meena savings: opening deposit
((SELECT id FROM accounts WHERE account_number = '100000000003'), NULL,
 'deposit', 5000.00, 5000.00, 'Opening deposit', NOW() - INTERVAL 9 DAY),

-- 4. Anand savings: ATM withdrawal
((SELECT id FROM accounts WHERE account_number = '100000000001'), NULL,
 'withdrawal', 3000.00, 22000.00, 'ATM withdrawal', NOW() - INTERVAL 7 DAY),

-- 5. Anand savings -> Meena savings: transfer of 4000
((SELECT id FROM accounts WHERE account_number = '100000000001'),
 (SELECT id FROM accounts WHERE account_number = '100000000003'),
 'transfer_out', 4000.00, 18000.00, 'Rent share', NOW() - INTERVAL 2 DAY),
((SELECT id FROM accounts WHERE account_number = '100000000003'),
 (SELECT id FROM accounts WHERE account_number = '100000000001'),
 'transfer_in', 4000.00, 9000.00, 'Rent share', NOW() - INTERVAL 2 DAY),

-- 6. Anand current: salary credit
((SELECT id FROM accounts WHERE account_number = '100000000002'), NULL,
 'deposit', 1500.00, 11500.00, 'Salary credit', NOW() - INTERVAL 1 DAY),

-- 7. Meena savings: bill payment (today)
((SELECT id FROM accounts WHERE account_number = '100000000003'), NULL,
 'withdrawal', 1000.00, 8000.00, 'Bill payment', NOW());
