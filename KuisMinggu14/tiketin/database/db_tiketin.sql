-- =====================================================================
-- TIKETIN - Skema MySQL 8 / MariaDB (13 tabel, PRD v2 §7)
-- Setara dengan app/Database/Migrations. Data contoh diisi lewat seeder:
--   php spark db:seed DatabaseSeeder
-- =====================================================================
CREATE DATABASE IF NOT EXISTS db_tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_tiketin;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name   VARCHAR(30)  NOT NULL UNIQUE,
    label       VARCHAR(50)  NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    phone         VARCHAR(20)  NULL,
    organization  VARCHAR(120) NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at    DATETIME NULL,
    updated_at    DATETIME NULL,
    KEY idx_users_role (role_id),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE event_categories (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(80)  NOT NULL,
    slug          VARCHAR(90)  NOT NULL UNIQUE,
    icon          VARCHAR(40)  NOT NULL DEFAULT 'bi-ticket-perforated',
    color         CHAR(7)      NOT NULL DEFAULT '#6D28D9',
    description   VARCHAR(255) NULL,
    created_at    DATETIME NULL,
    updated_at    DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE events (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT UNSIGNED NOT NULL,
    category_id  INT UNSIGNED NOT NULL,
    event_name   VARCHAR(150) NOT NULL,
    slug         VARCHAR(170) NOT NULL UNIQUE,
    description  TEXT NOT NULL,
    poster       VARCHAR(100) NULL,
    event_date   DATE NOT NULL,
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    venue        VARCHAR(120) NOT NULL,
    address      VARCHAR(255) NOT NULL,
    city         VARCHAR(60)  NOT NULL,
    status       ENUM('draft','review','published','archived') NOT NULL DEFAULT 'draft',
    created_at   DATETIME NULL,
    updated_at   DATETIME NULL,
    deleted_at   DATETIME NULL,
    KEY idx_events_status_date (status, event_date),
    KEY idx_events_organizer (organizer_id),
    KEY idx_events_category (category_id),
    CONSTRAINT fk_events_organizer FOREIGN KEY (organizer_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_events_category  FOREIGN KEY (category_id) REFERENCES event_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE ticket_categories (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id      INT UNSIGNED NOT NULL,
    ticket_name   VARCHAR(60)  NOT NULL,
    description   VARCHAR(255) NULL,
    price         INT UNSIGNED NOT NULL DEFAULT 0,
    quota         INT UNSIGNED NOT NULL,
    reserved_qty  INT UNSIGNED NOT NULL DEFAULT 0,
    sold_qty      INT UNSIGNED NOT NULL DEFAULT 0,
    max_per_order INT UNSIGNED NOT NULL DEFAULT 5,
    sale_start    DATETIME NOT NULL,
    sale_end      DATETIME NOT NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at    DATETIME NULL,
    updated_at    DATETIME NULL,
    KEY idx_tc_event (event_id),
    CONSTRAINT fk_tc_event FOREIGN KEY (event_id) REFERENCES events(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_tc_stock CHECK (reserved_qty + sold_qty <= quota)   -- MySQL 8.0.16+: anti-overselling di level DB
) ENGINE=InnoDB;

CREATE TABLE event_officers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id    INT UNSIGNED NOT NULL,
    officer_id  INT UNSIGNED NOT NULL,
    assigned_at DATETIME NULL,
    UNIQUE KEY uq_event_officer (event_id, officer_id),
    CONSTRAINT fk_eo_event   FOREIGN KEY (event_id)   REFERENCES events(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_eo_officer FOREIGN KEY (officer_id) REFERENCES users(id)  ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code  VARCHAR(30)  NOT NULL UNIQUE,
    user_id       INT UNSIGNED NOT NULL,
    event_id      INT UNSIGNED NOT NULL,
    contact_name  VARCHAR(100) NOT NULL,
    contact_email VARCHAR(150) NOT NULL,
    contact_phone VARCHAR(20)  NOT NULL,
    booking_date  DATETIME NOT NULL,
    subtotal      INT UNSIGNED NOT NULL,
    admin_fee     INT UNSIGNED NOT NULL DEFAULT 0,
    discount      INT UNSIGNED NOT NULL DEFAULT 0,
    total_amount  INT UNSIGNED NOT NULL,
    status        ENUM('pending','paid','expired','cancelled','refunded') NOT NULL DEFAULT 'pending',
    expired_at    DATETIME NOT NULL,
    paid_at       DATETIME NULL,
    created_at    DATETIME NULL,
    updated_at    DATETIME NULL,
    KEY idx_bookings_status_exp (status, expired_at),
    KEY idx_bookings_user (user_id),
    KEY idx_bookings_event (event_id),
    CONSTRAINT fk_bookings_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_event FOREIGN KEY (event_id) REFERENCES events(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE booking_items (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id         INT UNSIGNED NOT NULL,
    ticket_category_id INT UNSIGNED NOT NULL,
    ticket_name        VARCHAR(60)  NOT NULL,   -- snapshot nama kategori
    quantity           INT UNSIGNED NOT NULL,
    unit_price         INT UNSIGNED NOT NULL,   -- snapshot harga
    subtotal           INT UNSIGNED NOT NULL,
    attendees          TEXT NOT NULL,           -- JSON [{name,email}] sebelum e-ticket terbit
    KEY idx_bi_booking (booking_id),
    CONSTRAINT fk_bi_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_bi_ticket  FOREIGN KEY (ticket_category_id) REFERENCES ticket_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE payments (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id        INT UNSIGNED NOT NULL,
    payment_reference VARCHAR(40) NOT NULL UNIQUE,
    payment_method    VARCHAR(20) NOT NULL,
    va_number         VARCHAR(30) NULL,
    amount            INT UNSIGNED NOT NULL,
    payment_status    ENUM('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
    verified_by       INT UNSIGNED NULL,
    paid_at           DATETIME NULL,
    created_at        DATETIME NULL,
    updated_at        DATETIME NULL,
    KEY idx_payments_booking (booking_id),
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payment_logs (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id       INT UNSIGNED NULL,
    gateway_event_id VARCHAR(60) NOT NULL,
    payload          TEXT NOT NULL,
    signature_valid  TINYINT(1) NOT NULL DEFAULT 0,
    result           VARCHAR(120) NOT NULL,
    processed_at     DATETIME NOT NULL,
    KEY idx_pl_event (gateway_event_id),
    KEY idx_pl_payment (payment_id),
    CONSTRAINT fk_pl_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE e_tickets (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_item_id INT UNSIGNED NOT NULL,
    ticket_code     VARCHAR(20)  NOT NULL UNIQUE,
    attendee_name   VARCHAR(100) NOT NULL,
    attendee_email  VARCHAR(150) NOT NULL,
    qr_token        CHAR(40)     NOT NULL UNIQUE,   -- token acak 160-bit
    status          ENUM('valid','used','cancelled') NOT NULL DEFAULT 'valid',
    issued_at       DATETIME NOT NULL,
    used_at         DATETIME NULL,
    KEY idx_et_item (booking_item_id),
    CONSTRAINT fk_et_item FOREIGN KEY (booking_item_id) REFERENCES booking_items(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE check_ins (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    e_ticket_id  INT UNSIGNED NULL,                 -- NULL bila QR tidak dikenal
    event_id     INT UNSIGNED NOT NULL,
    officer_id   INT UNSIGNED NOT NULL,
    scanned_code VARCHAR(60) NOT NULL,
    checkin_time DATETIME NOT NULL,
    status       ENUM('success','rejected') NOT NULL DEFAULT 'success',
    note         VARCHAR(150) NULL,
    KEY idx_ci_event_status (event_id, status),
    KEY idx_ci_ticket (e_ticket_id),
    CONSTRAINT fk_ci_ticket  FOREIGN KEY (e_ticket_id) REFERENCES e_tickets(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_ci_event   FOREIGN KEY (event_id)    REFERENCES events(id)    ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ci_officer FOREIGN KEY (officer_id)  REFERENCES users(id)     ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    activity    VARCHAR(50)  NOT NULL,
    description VARCHAR(255) NOT NULL,
    ip_address  VARCHAR(45)  NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_al_user (user_id),
    KEY idx_al_created (created_at),
    CONSTRAINT fk_al_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
