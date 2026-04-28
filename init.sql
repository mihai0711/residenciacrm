-- Residencia CRM - Database Initialization Script

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'agent') NOT NULL DEFAULT 'agent',
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a default admin user (password: admin123)
-- Hash generated for 'admin123' via standard bcrypt
INSERT IGNORE INTO `users` (`username`, `password_hash`, `role`, `name`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator');

CREATE TABLE IF NOT EXISTS `clients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `notes` TEXT,
    `added_by_user_id` INT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`added_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS `lands` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT,
    `location_url` VARCHAR(255),
    `total_area_sqm` DECIMAL(10,2),
    `price_sqm` DECIMAL(12,2) DEFAULT NULL,
    `price_total` DECIMAL(12,2) DEFAULT NULL,
    `utilities_price` DECIMAL(12,2) DEFAULT 0,
    `utilities_installed` TINYINT(1) DEFAULT 0,
    `roads_price` DECIMAL(12,2) DEFAULT 0,
    `is_parcelled` TINYINT(1) DEFAULT 0,
    `map_background_path` VARCHAR(255) DEFAULT NULL, -- Image for drawing parcels map
    `annotations` TEXT DEFAULT NULL, -- JSON array of extra CAD drawings (arrows, dimensions)
    `status` ENUM('available', 'reserved', 'sold') DEFAULT 'available',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `parcels` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `land_id` INT NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `area_sqm` DECIMAL(10,2) NOT NULL,
    `price_sqm` DECIMAL(12,2) DEFAULT NULL,
    `price_total` DECIMAL(12,2) DEFAULT NULL,
    `permit_price` DECIMAL(12,2) DEFAULT 0,
    `status` ENUM('available', 'reserved', 'sold') DEFAULT 'available',
    `polygon_points` TEXT DEFAULT NULL, -- JSON array of [{x,y}] for map drawing
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`land_id`) REFERENCES `lands`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `media` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reference_type` ENUM('land', 'parcel') NOT NULL,
    `reference_id` INT NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_name` VARCHAR(150) NOT NULL,
    `title` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `is_document` TINYINT(1) DEFAULT 0, -- 0 for images, 1 for documents like PDF
    `expires_at` DATE DEFAULT NULL,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `offers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT NOT NULL,
    `created_by_user_id` INT,
    `unique_token` VARCHAR(64) NOT NULL UNIQUE,
    `title` VARCHAR(150),
    `message` TEXT,
    `language` ENUM('ro', 'en', 'he') DEFAULT 'ro',
    `view_count` INT DEFAULT 0,
    `last_viewed_at` TIMESTAMP NULL DEFAULT NULL,
    `valid_until` DATE DEFAULT NULL,
    `status` ENUM('sent', 'negotiating', 'accepted', 'rejected') DEFAULT 'sent',
    `internal_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS `offer_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `offer_id` INT NOT NULL,
    `item_type` ENUM('land', 'parcel', 'remaining_land') NOT NULL,
    `item_id` INT NOT NULL,
    `custom_price` DECIMAL(12,2) DEFAULT NULL,
    `price_breakdown` JSON DEFAULT NULL,
    FOREIGN KEY (`offer_id`) REFERENCES `offers`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `offer_documents` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `offer_id` INT NOT NULL,
    `media_id` INT NOT NULL,
    FOREIGN KEY (`offer_id`) REFERENCES `offers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`media_id`) REFERENCES `media`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `client_interactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `type` ENUM('call', 'email', 'meeting', 'note') DEFAULT 'note',
    `notes` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT
);

CREATE TABLE IF NOT EXISTS `system_notes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `entity_type` ENUM('offer', 'client', 'land', 'parcel') NOT NULL,
    `entity_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `content` TEXT NOT NULL,
    `is_private` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES ('company_logo', '');
