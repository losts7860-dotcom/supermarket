-- ==============================
-- CREATE DATABASE
-- ==============================
DROP DATABASE IF EXISTS supermarket;
CREATE DATABASE supermarket;
USE supermarket;

-- ==============================
-- USERS TABLE
-- ==============================
CREATE TABLE IF NOT EXISTS users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','worker') NOT NULL,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Default users
INSERT INTO users(username,password,role) VALUES
('admin','1234','admin'),
('worker','1234','worker');

-- ==============================
-- ITEMS TABLE
-- ==============================
CREATE TABLE IF NOT EXISTS items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 serial VARCHAR(50) UNIQUE,
 price DECIMAL(10,2) DEFAULT 0,
 quantity DECIMAL(10,2) DEFAULT 0,
 unit VARCHAR(10) DEFAULT 'pcs',
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ==============================
-- SALES TABLE
-- ==============================
CREATE TABLE IF NOT EXISTS sales(
 id INT AUTO_INCREMENT PRIMARY KEY,
 item_id INT NOT NULL,
 qty DECIMAL(10,2) NOT NULL,
 total DECIMAL(10,2) NOT NULL,
 sold_by VARCHAR(50),
 sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(item_id) REFERENCES items(id) ON DELETE CASCADE ON UPDATE CASCADE
);