-- MySQL schema for restaurant e-commerce

-- Replaces the old 'settings' table for better structure and admin panel management.
CREATE TABLE IF NOT EXISTS configurations (
  id INT PRIMARY KEY AUTO_INCREMENT,
  key_name VARCHAR(64) UNIQUE NOT NULL,
  key_value TEXT,
  description VARCHAR(255)
);

-- For managing content of front-page sections like About Us.
CREATE TABLE IF NOT EXISTS pages (
  id INT PRIMARY KEY AUTO_INCREMENT,
  slug VARCHAR(128) UNIQUE NOT NULL, -- e.g., 'about-us', 'our-story'
  title VARCHAR(255) NOT NULL,
  content LONGTEXT,
  is_active TINYINT(1) DEFAULT 1
);

-- For the new Testimonials section.
CREATE TABLE IF NOT EXISTS testimonials (
  id INT PRIMARY KEY AUTO_INCREMENT,
  customer_name VARCHAR(128) NOT NULL,
  quote TEXT NOT NULL,
  is_active TINYINT(1) DEFAULT 1
);

-- For a potential FAQ section, good for future-proofing Page Management.
CREATE TABLE IF NOT EXISTS faqs (
  id INT PRIMARY KEY AUTO_INCREMENT,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  is_active TINYINT(1) DEFAULT 1
);

-- Manages contact info, allowing it to be edited from the admin panel.
CREATE TABLE IF NOT EXISTS contacts (
  id INT PRIMARY KEY AUTO_INCREMENT,
  type ENUM('whatsapp', 'email', 'address') NOT NULL,
  value VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) DEFAULT 0 -- To identify the Primary WhatsApp number for orders
);

CREATE TABLE IF NOT EXISTS categories (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(128) NOT NULL,
  description TEXT,
  active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  category_id INT NOT NULL,
  name VARCHAR(128) NOT NULL,
  description TEXT,
  base_price DECIMAL(12,2) NOT NULL,
  active TINYINT(1) DEFAULT 1,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS item_images (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  url VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) DEFAULT 0,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS base_variants (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  label VARCHAR(128) NOT NULL,
  price_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS additional_variants (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  label VARCHAR(128) NOT NULL,
  price_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Updated discounts table for more robust rules and coupon codes.
CREATE TABLE IF NOT EXISTS discounts (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(128) NOT NULL,
  description TEXT,
  type ENUM('percentage','fixed') NOT NULL,
  value DECIMAL(12,2) NOT NULL,
  min_quantity INT DEFAULT 0,
  min_total DECIMAL(12,2) DEFAULT 0,
  combinable TINYINT(1) DEFAULT 0,
  activation ENUM('auto','code','click') DEFAULT 'auto',
  code VARCHAR(64) UNIQUE, -- For coupon codes
  active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS orders (
  id INT PRIMARY KEY AUTO_INCREMENT,
  tracking_code VARCHAR(64) UNIQUE,
  customer_name VARCHAR(128) NOT NULL,
  whatsapp VARCHAR(32) NOT NULL,
  email VARCHAR(128),
  address_street VARCHAR(255),
  address_number VARCHAR(64),
  address_floor VARCHAR(64),
  address_kecamatan VARCHAR(128),
  address_kelurahan VARCHAR(128),
  payment_method VARCHAR(64) NOT NULL,
  payment_proof_path VARCHAR(255),
  subtotal DECIMAL(12,2) NOT NULL,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(12,2) NOT NULL DEFAULT 0,
  additional_charges DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL,
  status ENUM('unconfirmed','payment_confirmed','process','delivery','complete','canceled','declined') DEFAULT 'unconfirmed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  order_id INT NOT NULL,
  item_id INT, -- Can be NULL if the item is deleted later
  item_name VARCHAR(128) NOT NULL,
  base_price DECIMAL(12,2) NOT NULL,
  quantity INT NOT NULL,
  base_variant_label VARCHAR(128),
  base_variant_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  additional_variants JSON,
  line_total DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL
);

-- Updated payment_methods table with QR code and proof requirement flag.
CREATE TABLE IF NOT EXISTS payment_methods (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(64) NOT NULL,
  account_details VARCHAR(255),
  qr_code_url VARCHAR(255), -- For QR codes like QRIS
  proof_required TINYINT(1) DEFAULT 1,
  active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS costs (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(64) NOT NULL,
  type ENUM('tax','shipping','additional') NOT NULL,
  value DECIMAL(12,2) NOT NULL,
  active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS banners (
  id INT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(128),
  subtitle VARCHAR(256),
  image_url VARCHAR(255) NOT NULL,
  sort_order INT DEFAULT 0,
  active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS articles (
  id INT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL,
  content LONGTEXT,
  image_url VARCHAR(255),
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- For managing footer content from the admin panel.
CREATE TABLE IF NOT EXISTS footer_sections (
  id INT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(128) NOT NULL,
  content TEXT,
  sort_order INT DEFAULT 0,
  active TINYINT(1) DEFAULT 1
);
