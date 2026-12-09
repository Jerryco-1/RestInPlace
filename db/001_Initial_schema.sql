
CREATE DATABASE IF NOT EXISTS cemetery_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE cemetery_db;

-- =====================================================
-- USERS & ROLES
-- =====================================================

CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(60) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(120) NOT NULL,
    email       VARCHAR(120),
    role        ENUM('admin','manager') NOT NULL DEFAULT 'manager',
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =====================================================
-- PLOTS / NICHES
-- =====================================================

CREATE TABLE IF NOT EXISTS plots (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    plot_code   VARCHAR(30) NOT NULL UNIQUE,
    section     VARCHAR(60) NOT NULL,
    block       VARCHAR(30),
    plot_type   ENUM(
        'ground_lot',
        'lawn_lot',
        'apartment_niche',
        'bone_vault'
    ) NOT NULL,
    capacity    INT NOT NULL DEFAULT 1,
    status      ENUM(
        'available',
        'reserved',
        'occupied',
        'maintenance'
    ) NOT NULL DEFAULT 'available',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =====================================================
-- CLIENTS
-- =====================================================

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY
) ENGINE=InnoDB;


-- =====================================================
-- RESERVATIONS
-- =====================================================

CREATE TABLE IF NOT EXISTS reservations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_no  VARCHAR(30) NOT NULL UNIQUE,
    client_id       INT NOT NULL,
    plot_id         INT NOT NULL,
    reserved_by     INT NOT NULL COMMENT 'users.id',
    reservation_date DATE NOT NULL,
    status          ENUM(
        'pending_payment',
        'active',
        'cancelled',
        'completed'
    ) NOT NULL DEFAULT 'pending_payment',
    total_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance         DECIMAL(12,2)
                    GENERATED ALWAYS AS (total_amount - amount_paid) STORED,
    notes           TEXT,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (client_id)
        REFERENCES clients(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (plot_id)
        REFERENCES plots(id)
        ON DELETE RESTRICT,

    FOREIGN KEY (reserved_by)
        REFERENCES users(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- =====================================================
-- AUDIT LOG
-- =====================================================

CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    username    VARCHAR(60),
    action      VARCHAR(80) NOT NULL,
    module      VARCHAR(40) NOT NULL,
    description TEXT,
    ip_address  VARCHAR(45),
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;


-- =====================================================
-- DEFAULT USERS
-- Password hash retained from your original code
-- =====================================================

INSERT INTO users
(username, password, full_name, email, role)
VALUES
(
    'admin',
    '$2y$10$aDuWQpNwooALJLztZo/m6eU4Wj9g.6YeJG52QQVfRt7VasaxzINu2',
    'System Administrator',
    'admin@cemetery.local',
    'admin'
),
(
    'manager1',
    '$2y$10$aDuWQpNwooALJLztZo/m6eU4Wj9g.6YeJG52QQVfRt7VasaxzINu2',
    'Maria Santos',
    'manager@cemetery.local',
    'manager'
);
