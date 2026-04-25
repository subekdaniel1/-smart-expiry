-- Smart Inventory and Expiry Tracker Database Schema
-- Optimized for MariaDB 10.4.32

CREATE DATABASE IF NOT EXISTS smart_expiry DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_expiry;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','manager','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    batch_number VARCHAR(50) DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(20) DEFAULT 'pieces',
    expiry_date DATE NOT NULL,
    threshold_days INT NOT NULL DEFAULT 7,
    purchase_price DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('active','expired','expiring','depleted') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_category (category_id)
) ENGINE=InnoDB;

-- Alerts table (dashboard notifications)
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    alert_type ENUM('expiring','expired','low_stock') NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at),
    INDEX idx_type (alert_type)
) ENGINE=InnoDB;

-- Waste logs table (for reporting)
CREATE TABLE IF NOT EXISTS waste_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    category_id INT DEFAULT NULL,
    quantity_wasted INT NOT NULL,
    unit VARCHAR(20) DEFAULT 'pieces',
    expiry_date DATE NOT NULL,
    waste_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    potential_loss DECIMAL(10,2) DEFAULT 0.00,
    reason ENUM('expired','damaged','other') DEFAULT 'expired',
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_waste_date (waste_date),
    INDEX idx_user_waste (user_id),
    INDEX idx_category_waste (category_id)
) ENGINE=InnoDB;

-- Activity logs
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(30) NOT NULL,
    entity_id INT DEFAULT NULL,
    details TEXT,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_activity (user_id, created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB;

-- Insert default categories
INSERT INTO categories (name, description) VALUES
('Food & Beverages', 'Edible items and drinks'),
('Pharmaceuticals', 'Medicines and health products'),
('Dairy & Frozen', 'Milk, cheese, frozen foods'),
('Cosmetics', 'Beauty and personal care'),
('Household', 'Cleaning and household supplies'),
('Other', 'Miscellaneous items')
ON DUPLICATE KEY UPDATE name=name;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@smartexpiry.com', '$2y$10$M96BOVAgGelI78ZnTztqM.KWtuezyaVyjYvA7PdeD5WyfV9VEYJrK', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE username=username;

