-- sql/schema.sql
-- BankCore - Bank Management System (MariaDB / MySQL)
-- MySQL Workbench: File > Open SQL Script, then Ctrl + Shift + Enter

CREATE DATABASE IF NOT EXISTS bank_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bank_management;

-- Bank staff who can sign in to the portal
CREATE TABLE IF NOT EXISTS admins (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(50) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,              -- password_hash() output only
  full_name   VARCHAR(100) NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bank customers (KYC details)
CREATE TABLE IF NOT EXISTS customers (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  phone          VARCHAR(15) NOT NULL,
  address        VARCHAR(255) NOT NULL,
  date_of_birth  DATE NOT NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bank accounts (one customer can hold many accounts)
CREATE TABLE IF NOT EXISTS accounts (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  account_number  VARCHAR(20) NOT NULL UNIQUE,
  customer_id     INT NOT NULL,
  account_type    ENUM('savings', 'current') NOT NULL DEFAULT 'savings',
  balance         DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  status          ENUM('active', 'frozen', 'closed') NOT NULL DEFAULT 'active',
  opened_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_balance_non_negative CHECK (balance >= 0),
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Every money movement is recorded here
CREATE TABLE IF NOT EXISTS transactions (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  account_id          INT NOT NULL,
  related_account_id  INT NULL,                   -- other account in a transfer
  type                ENUM('deposit', 'withdrawal', 'transfer_in', 'transfer_out') NOT NULL,
  amount              DECIMAL(15,2) NOT NULL,
  balance_after       DECIMAL(15,2) NOT NULL,
  description         VARCHAR(255),
  created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
  FOREIGN KEY (related_account_id) REFERENCES accounts(id) ON DELETE SET NULL
) ENGINE=InnoDB;
