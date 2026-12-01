-- sql/workbench_checks.sql
-- Run these in MySQL Workbench.
-- Put the cursor inside ONE query and press Ctrl + Enter to run only that query.

USE bank_management;

-- =====================================================================
-- 1. VIEWS (they also appear under Schemas > bank_management > Views)
-- =====================================================================
CREATE OR REPLACE VIEW v_account_overview AS
SELECT a.account_number,
       c.full_name,
       c.email,
       c.phone,
       a.account_type,
       a.balance,
       a.status,
       a.opened_at
FROM accounts a
JOIN customers c ON c.id = a.customer_id;

CREATE OR REPLACE VIEW v_transaction_ledger AS
SELECT t.id,
       t.created_at,
       a.account_number,
       c.full_name,
       t.type,
       t.amount,
       t.balance_after,
       ra.account_number AS related_account,
       t.description
FROM transactions t
JOIN accounts a ON a.id = t.account_id
JOIN customers c ON c.id = a.customer_id
LEFT JOIN accounts ra ON ra.id = t.related_account_id;

-- =====================================================================
-- 2. ALL ACCOUNTS
-- =====================================================================
SELECT * FROM v_account_overview ORDER BY account_number;

-- =====================================================================
-- 3. FULL LEDGER (latest first)
-- =====================================================================
SELECT * FROM v_transaction_ledger ORDER BY id DESC;

-- =====================================================================
-- 4. LEDGER OF ONE ACCOUNT
--    Change the account number in the SET line, then run the SET line
--    and the SELECT line again.
-- =====================================================================
SET @acc = '100000000001';

SELECT t.id,
       t.created_at,
       t.type,
       t.amount,
       t.balance_after,
       t.description,
       ra.account_number AS related_account
FROM transactions t
JOIN accounts a ON a.id = t.account_id
LEFT JOIN accounts ra ON ra.id = t.related_account_id
WHERE a.account_number = @acc
ORDER BY t.id;

-- =====================================================================
-- 5. RECONCILIATION
--    stored balance must equal the last ledger balance.
--    Every row should show matches = 1.
-- =====================================================================
SELECT a.account_number,
       a.balance                          AS stored_balance,
       COALESCE(last_t.balance_after, 0)  AS ledger_balance,
       (a.balance = COALESCE(last_t.balance_after, 0)) AS matches
FROM accounts a
LEFT JOIN (
    SELECT account_id, MAX(id) AS max_id
    FROM transactions
    GROUP BY account_id
) m ON m.account_id = a.id
LEFT JOIN transactions last_t ON last_t.id = m.max_id;

-- =====================================================================
-- 6. TRANSFER INTEGRITY
--    Money sent out must equal money received. balanced should be 1.
-- =====================================================================
SELECT SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END) AS total_sent,
       SUM(CASE WHEN type = 'transfer_in'  THEN amount ELSE 0 END) AS total_received,
       SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END)
         = SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END) AS balanced
FROM transactions;

-- =====================================================================
-- 7. BANK TOTALS
-- =====================================================================
SELECT (SELECT COUNT(*) FROM customers)                              AS customers,
       (SELECT COUNT(*) FROM accounts WHERE status = 'active')       AS active_accounts,
       (SELECT COALESCE(SUM(balance), 0) FROM accounts)              AS total_deposits_held;

-- =====================================================================
-- 8. MONEY MOVEMENT PER DAY AND TYPE
-- =====================================================================
SELECT DATE(created_at) AS day,
       type,
       COUNT(*)         AS txn_count,
       SUM(amount)      AS total_amount
FROM transactions
GROUP BY DATE(created_at), type
ORDER BY day DESC, type;

-- =====================================================================
-- 9. DATA QUALITY
--    Each query should return NO rows.
-- =====================================================================
SELECT * FROM accounts WHERE balance < 0;

-- Customers without any account (empty result = every customer has an account)
SELECT c.*
FROM customers c
LEFT JOIN accounts a ON a.customer_id = c.id
WHERE a.id IS NULL;

-- =====================================================================
-- 10. TOP 5 BIGGEST TRANSACTIONS
-- =====================================================================
SELECT * FROM v_transaction_ledger ORDER BY amount DESC LIMIT 5;
