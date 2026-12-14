-- ParcelTrack Lite – checkpoint schema (STTCK3033, Group 1)
-- Import in HeidiSQL / Adminer / phpMyAdmin. Creates database `parceltrack_db`.
-- All seed data is FAKE test data (policy P4). Seed password for every account: Demo@12345

DROP DATABASE IF EXISTS parceltrack_db;
CREATE DATABASE parceltrack_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parceltrack_db;

-- ---------------------------------------------------------------
-- USERS: Seller, Rider and Admin are roles in one table
-- ---------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fullname      VARCHAR(100)  NOT NULL,
  email         VARCHAR(150)  NOT NULL,
  password_hash VARCHAR(255)  NOT NULL,              -- bcrypt (SR02)
  role          ENUM('admin','seller','rider') NOT NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,     -- disabled accounts blocked (SR04, P1)
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- PARCELS
-- ---------------------------------------------------------------
CREATE TABLE parcels (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_number   CHAR(14)      NOT NULL,           -- e.g. RX7F3K9Q2M8B4D (SR07)
  seller_id         INT UNSIGNED  NOT NULL,
  assigned_rider_id INT UNSIGNED  NULL,
  recipient_name    VARCHAR(100)  NOT NULL,
  recipient_phone   VARCHAR(15)   NOT NULL,           -- stored as text
  recipient_address VARCHAR(255)  NOT NULL,
  weight            DECIMAL(6,2)  NOT NULL,
  current_status    ENUM('Registered','Assigned','Picked Up','In Transit','Out for Delivery','Delivered','Failed Delivery')
                    NOT NULL DEFAULT 'Registered',
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  delivered_at      DATETIME      NULL,
  UNIQUE KEY uq_parcels_tracking (tracking_number),
  KEY idx_parcels_seller (seller_id),
  KEY idx_parcels_rider (assigned_rider_id),
  CONSTRAINT fk_parcels_seller FOREIGN KEY (seller_id)         REFERENCES users(id),
  CONSTRAINT fk_parcels_rider  FOREIGN KEY (assigned_rider_id) REFERENCES users(id),
  CONSTRAINT chk_weight_positive CHECK (weight > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- STATUS_HISTORY: every parcel has >= 1 entry (Registered)
-- ---------------------------------------------------------------
CREATE TABLE status_history (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parcel_id       INT UNSIGNED NOT NULL,
  status          ENUM('Registered','Assigned','Picked Up','In Transit','Out for Delivery','Delivered','Failed Delivery') NOT NULL,
  changed_by      INT UNSIGNED NOT NULL,
  changed_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  proof_photo_key VARCHAR(80)  NULL,                  -- points to private storage (SR09, later)
  KEY idx_history_parcel (parcel_id),
  CONSTRAINT fk_history_parcel FOREIGN KEY (parcel_id)  REFERENCES parcels(id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user   FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- AUDIT_LOGS: no passwords, no full addresses (SR10, P5)
-- ---------------------------------------------------------------
CREATE TABLE audit_logs (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,                    -- NULL e.g. failed login for unknown email
  event_type    VARCHAR(40)  NOT NULL,
  outcome       ENUM('success','failure') NOT NULL,
  detail        VARCHAR(150) NULL,                    -- short non-sensitive note
  ip_address    VARCHAR(45)  NULL,
  occurred_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_time (occurred_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- RATE_LIMIT_EVENTS: storage for failed-login lockout (SR03)
-- and public tracking lookup limits (SR07)
-- ---------------------------------------------------------------
CREATE TABLE rate_limit_events (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action       ENUM('login_fail','track_lookup') NOT NULL,
  subject      VARCHAR(150) NOT NULL,                 -- email for logins, IP for lookups
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rl_subject (action, subject, attempted_at),
  KEY idx_rl_ip (action, ip_address, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- FAKE SEED DATA  (password for all: Demo@12345)
-- ---------------------------------------------------------------
SET @pw = '$2y$12$1uGF89Dy5F9vY5fXsmwRWeq.3mZ0Wz0SX1PML2KF6fUF4NK08bvLm';

INSERT INTO users (fullname, email, password_hash, role, is_active) VALUES
 ('System Admin',  'admin@rapidexpress.test',   @pw, 'admin',  1),  -- id 1
 ('Seller Alpha',  'sellera@rapidexpress.test', @pw, 'seller', 1),  -- id 2
 ('Seller Beta',   'sellerb@rapidexpress.test', @pw, 'seller', 1),  -- id 3
 ('Rider One',     'rider1@rapidexpress.test',  @pw, 'rider',  1),  -- id 4
 ('Rider Two',     'rider2@rapidexpress.test',  @pw, 'rider',  1),  -- id 5
 ('Rider Disabled','rider3@rapidexpress.test',  @pw, 'rider',  0);  -- id 6 (P1 test)

-- One existing parcel owned by Seller Beta (used to prove Seller A cannot read it)
INSERT INTO parcels (tracking_number, seller_id, recipient_name, recipient_phone, recipient_address, weight)
VALUES ('RXBETA0000TEST', 3, 'Test Recipient B', '0123456789', '1 Jalan Ujian, 06000 Jitra, Kedah', 1.50);
INSERT INTO status_history (parcel_id, status, changed_by) VALUES (1, 'Registered', 3);
