
-- Cemetery Reservation System Database Schema
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS cemetery_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cemetery_db;

-- ============================================================
-- USERS & ROLES
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(60)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(120),
    role        ENUM('admin','manager') NOT NULL DEFAULT 'manager',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- PLOTS / NICHES
-- ============================================================
CREATE TABLE IF NOT EXISTS plots (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    plot_code   VARCHAR(30)  NOT NULL UNIQUE,
    section     VARCHAR(60)  NOT NULL,
    block       VARCHAR(30),
    plot_type   ENUM('ground_lot','lawn_lot','apartment_niche','bone_vault') NOT NULL,
    capacity    INT          NOT NULL DEFAULT 1,
    price       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status      ENUM('available','reserved','occupied','maintenance') NOT NULL DEFAULT 'available',
    notes       TEXT,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- CLIENTS / APPLICANTS
-- ============================================================
CREATE TABLE IF NOT EXISTS clients (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120) NOT NULL,
    address         TEXT,
    contact_number  VARCHAR(30),
    email           VARCHAR(120),
    relationship    VARCHAR(60)  COMMENT 'Relationship to deceased',
    next_of_kin     VARCHAR(120),
    kin_contact     VARCHAR(30),
    notes           TEXT,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- RESERVATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS reservations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_no  VARCHAR(30)  NOT NULL UNIQUE,
    client_id       INT          NOT NULL,
    plot_id         INT          NOT NULL,
    reserved_by     INT          NOT NULL COMMENT 'users.id',
    reservation_date DATE        NOT NULL,
    status          ENUM('pending_payment','active','cancelled','completed') NOT NULL DEFAULT 'pending_payment',
    total_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance         DECIMAL(12,2) GENERATED ALWAYS AS (total_amount - amount_paid) STORED,
    notes           TEXT,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id)   REFERENCES clients(id)  ON DELETE RESTRICT,
    FOREIGN KEY (plot_id)     REFERENCES plots(id)    ON DELETE RESTRICT,
    FOREIGN KEY (reserved_by) REFERENCES users(id)    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- PAYMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT          NOT NULL,
    payment_date    DATE         NOT NULL,
    amount          DECIMAL(12,2) NOT NULL,
    payment_method  ENUM('cash','check','bank_transfer','gcash','maya','other') NOT NULL DEFAULT 'cash',
    reference_no    VARCHAR(80),
    or_number       VARCHAR(80)  COMMENT 'Official Receipt number',
    recorded_by     INT          NOT NULL COMMENT 'users.id',
    notes           TEXT,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by)    REFERENCES users(id)         ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- BURIAL / INTERMENT RECORDS
-- ============================================================
CREATE TABLE IF NOT EXISTS burials (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT          NOT NULL,
    plot_id         INT          NOT NULL,
    deceased_name   VARCHAR(120) NOT NULL,
    birth_date      DATE,
    death_date      DATE         NOT NULL,
    burial_date     DATE         NOT NULL,
    permit_no       VARCHAR(80)  COMMENT 'Burial permit / certificate reference',
    tier_level      INT          NOT NULL DEFAULT 1 COMMENT 'For multi-level vaults',
    service_notes   TEXT,
    recorded_by     INT          NOT NULL COMMENT 'users.id',
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE RESTRICT,
    FOREIGN KEY (plot_id)        REFERENCES plots(id)         ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by)    REFERENCES users(id)          ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- RENEWALS / MAINTENANCE TRACKING
-- ============================================================
CREATE TABLE IF NOT EXISTS renewals (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    plot_id         INT          NOT NULL,
    client_id       INT          NOT NULL,
    renewal_type    ENUM('annual_maintenance','lease_renewal','transfer','exhumation') NOT NULL,
    due_date        DATE         NOT NULL,
    paid_date       DATE,
    amount          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status          ENUM('pending','paid','overdue') NOT NULL DEFAULT 'pending',
    notes           TEXT,
    recorded_by     INT          NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plot_id)     REFERENCES plots(id)    ON DELETE RESTRICT,
    FOREIGN KEY (client_id)   REFERENCES clients(id)  ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES users(id)    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- AUDIT LOG
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    username    VARCHAR(60),
    action      VARCHAR(80)  NOT NULL,
    module      VARCHAR(40)  NOT NULL,
    description TEXT,
    ip_address  VARCHAR(45),
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


-- Default admin: admin / admin123  (change after first login!)
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$aDuWQpNwooALJLztZo/m6eU4Wj9g.6YeJG52QQVfRt7VasaxzINu2', 'System Administrator', 'admin@cemetery.local', 'admin'),
('manager1', '$2y$10$aDuWQpNwooALJLztZo/m6eU4Wj9g.6YeJG52QQVfRt7VasaxzINu2', 'Maria Santos', 'manager@cemetery.local', 'manager');
Displaying schema.sql.