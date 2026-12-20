CREATE DATABASE IF NOT EXISTS mini_kasir
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mini_kasir;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    brand VARCHAR(50) NOT NULL,
    size VARCHAR(10) NOT NULL,
    price INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0, -- UNSIGNED mencegah stok negatif di level DB
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    total_amount INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    qty INT UNSIGNED NOT NULL,
    unit_price INT UNSIGNED NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- Data contoh
INSERT INTO products (sku, name, brand, size, price, stock) VALUES
('ORT-HYP-42', 'Hyperblast 2.0', 'Ortuseight', '42', 649000, 5),
('SPC-ACC-41', 'Accelerator Alpha', 'Specs', '41', 599000, 1),
('MLL-XYL-43', 'Xylos Running', 'Mills', '43', 529000, 3);