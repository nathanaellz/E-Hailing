-- =============================================================
--  Migration 008 — Wallet top-ups through a (simulated) payment page
--  For databases created before this feature. Fresh installs do NOT need this.
--
--  Run once:  C:\xampp\mysql\bin\mysql -u root < database\migrations\008_wallet_topups.sql
-- =============================================================

USE crab_db;

-- -------------------------------------------------------------
-- Wallet top-ups (SIMULATED — no real money moves)
--   A top-up starts as "pending" on the wallet page, then the passenger
--   confirms it on the secure payment page (passenger/topup.php) with a
--   one-time code. Only then is the money added to the wallet.
--   Only the last 4 digits of a bank account / a masked phone number are kept.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wallet_topups (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference       VARCHAR(20)   NOT NULL,                     -- e.g. CTU261130K7Q2ZB, shown to the passenger
  passenger_id    INT UNSIGNED  NOT NULL,
  amount          DECIMAL(8,2)  NOT NULL,
  method          ENUM('fpx','ewallet','card') NOT NULL,
  provider        VARCHAR(40)   NOT NULL,                     -- bank, e-wallet or card brand
  account_masked  VARCHAR(40)   NOT NULL,                     -- "•••• 4321", "012-•••6789", "Visa •••• 4242"
  card_id         INT UNSIGNED  NULL,
  status          ENUM('pending','success','failed','cancelled','expired') NOT NULL DEFAULT 'pending',
  attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,        -- wrong codes entered
  wallet_txn_id   INT UNSIGNED  NULL,                         -- the wallet entry, once successful
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at    DATETIME      NULL,
  CONSTRAINT fk_topup_passenger FOREIGN KEY (passenger_id) REFERENCES passengers(id) ON DELETE CASCADE,
  CONSTRAINT fk_topup_card      FOREIGN KEY (card_id)      REFERENCES payment_cards(id) ON DELETE SET NULL,
  CONSTRAINT fk_topup_txn       FOREIGN KEY (wallet_txn_id) REFERENCES wallet_transactions(id) ON DELETE SET NULL,
  UNIQUE KEY uq_topup_reference (reference),
  INDEX idx_topup_passenger (passenger_id, status)
) ENGINE=InnoDB;
