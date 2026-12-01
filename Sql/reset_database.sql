-- sql/reset_database.sql
-- !!! DANGER: deletes the WHOLE bank_management database !!!
-- (all customers, accounts, transactions and staff accounts are lost)
--
-- Use only for a fresh start during development.
-- After this, run: schema.sql, then sample_data.sql (optional).
-- MySQL Workbench: open this file, then press Ctrl + Shift + Enter.

DROP DATABASE IF EXISTS bank_management;
