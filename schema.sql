-- MySQL schema for restaurant e-commerce
CREATE TABLE IF NOT EXISTS settings (
  id INT PRIMARY KEY AUTO_INCREMENT,
  key_name VARCHAR(64) UNIQUE,
  value TEXT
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
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS item_images (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  url VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) DEFAULT 0,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE IF NOT EXISTS base_variants (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  label VARCHAR(128) NOT NULL,
  price_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE IF NOT EXISTS additional_variants (
  id INT PRIMARY KEY AUTO_INCREMENT,
  item_id INT NOT NULL,
  label VARCHAR(128) NOT NULL,
  price_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE IF NOT EXISTS discounts (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(128) NOT NULL,
  type ENUM('percentage','fixed') NOT NULL,
  value DECIMAL(12,2) NOT NULL,
  min_quantity INT DEFAULT 0,
  min_total DECIMAL(12,2) DEFAULT 0,
  combinable TINYINT(1) DEFAULT 1,
  activation ENUM('auto','code','click') DEFAULT 'auto',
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
  payment_method ENUM('bank_transfer','cod') NOT NULL,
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
  item_id INT NOT NULL,
  item_name VARCHAR(128) NOT NULL,
  base_price DECIMAL(12,2) NOT NULL,
  quantity INT NOT NULL,
  base_variant_label VARCHAR(128),
  base_variant_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  additional_variants JSON,
  line_total DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE IF NOT EXISTS payment_methods (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(64) NOT NULL,
  account_details VARCHAR(255),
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
