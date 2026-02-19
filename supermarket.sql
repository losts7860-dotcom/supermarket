-- Create database
CREATE DATABASE IF NOT EXISTS supermarket;
USE supermarket;

-- USERS table
CREATE TABLE IF NOT EXISTS users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','worker') NOT NULL
);

INSERT IGNORE INTO users (username,password,role) VALUES
('admin','1234','admin'),
('worker','1234','worker');

-- ITEMS table
CREATE TABLE IF NOT EXISTS items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 serial VARCHAR(50) UNIQUE,
 price DECIMAL(10,2) DEFAULT 0,
 quantity INT DEFAULT 0
);

-- SALES table
CREATE TABLE IF NOT EXISTS sales(
 id INT AUTO_INCREMENT PRIMARY KEY,
 item_id INT NOT NULL,
 qty INT NOT NULL,
 total DECIMAL(10,2) NOT NULL,
 sold_by VARCHAR(50),
 date DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (item_id) REFERENCES items(id)
);

-- DAILY BACKUP table
CREATE TABLE IF NOT EXISTS daily_backup(
 id INT AUTO_INCREMENT PRIMARY KEY,
 item_id INT,
 item_name VARCHAR(100),
 price DECIMAL(10,2),
 quantity INT,
 total_sales DECIMAL(10,2),
 backup_date DATE,
 UNIQUE KEY unique_daily(item_id, backup_date)
);