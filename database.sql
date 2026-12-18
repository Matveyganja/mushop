CREATE DATABASE IF NOT EXISTS music_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE music_shop;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    avatar_path VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    brand_id INT,
    category_id INT,
    image VARCHAR(500),
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('new', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'new',
    full_name VARCHAR(200),
    phone VARCHAR(50),
    address TEXT,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

INSERT INTO categories (name) VALUES
('Гитары'), ('Клавишные'), ('Ударные'), ('Духовые'), ('Струнные'), ('Электронные');

INSERT INTO brands (name) VALUES
('Fender'), ('Gibson'), ('Yamaha'), ('Roland'), ('Casio'), ('Ibanez'), ('Korg'), ('Pearl');

INSERT INTO users (username, email, password, role)
SELECT 'Администратор', 'admin@musicshop.local', '$2y$10$/rJoze6crA1VrWbJUHauFOX7GZeUc.sx2rKs4MMfD/AKn2xo.wfRm', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@musicshop.local');

INSERT INTO products (name, description, price, brand_id, category_id, image, stock) VALUES
('Fender Stratocaster', 'Легендарная электрогитара Fender Stratocaster. Идеальна для рока, блюза и поп-музыки.', 89990.00, 1, 1, 'images/products/fender-strat.jpg', 5),
('Yamaha P-45', 'Цифровое фортепиано Yamaha P-45 с 88 взвешенными клавишами.', 54990.00, 3, 2, 'images/products/yamaha-p45.jpg', 3),
('Roland TD-17KVX', 'Электронная ударная установка Roland TD-17KVX для дома и студии.', 129990.00, 4, 3, 'images/products/roland-td17.jpg', 2),
('Casio SA-77', 'Портативная клавиатура Casio SA-77 для начинающих музыкантов.', 8990.00, 5, 2, 'images/products/casio-sa77.jpg', 10),
('Ibanez RG550', 'Электрогитара Ibanez RG550 для тяжёлых стилей музыки.', 74990.00, 6, 1, 'images/products/ibanez-rg550.jpg', 4),
('Pearl Export EXX', 'Акустическая ударная установка Pearl Export EXX из 5 элементов.', 89990.00, 8, 3, 'images/products/pearl-exxx.jpg', 2),
('Korg Minilogue XD', 'Полифонический аналоговый синтезатор Korg Minilogue XD.', 79990.00, 7, 6, 'images/products/korg-minilogue.jpg', 3),
('Yamaha PSR-E373', 'Аранжировочная клавиатура Yamaha PSR-E373 с 61 клавишей.', 24990.00, 3, 2, 'images/products/yamaha-psr.jpg', 7);
-- Import once into an existing music_shop database. Existing orders and users are retained.
USE music_shop;
CREATE TABLE IF NOT EXISTS favorites (
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Restore the paths to the images included in this archive.
UPDATE products SET image = 'images/products/Fender Stratocaster.jpg' WHERE name = 'Fender Stratocaster';
UPDATE products SET image = 'images/products/Yamaha P-45.jpg' WHERE name = 'Yamaha P-45';
UPDATE products SET image = 'images/products/Roland TD-17KVX.webp' WHERE name = 'Roland TD-17KVX';
UPDATE products SET image = 'images/products/Casio SA-77.webp' WHERE name = 'Casio SA-77';
UPDATE products SET image = 'images/products/Ibanez RG550.jpg' WHERE name = 'Ibanez RG550';
UPDATE products SET image = 'images/products/Pearl Export EXX.jpg' WHERE name = 'Pearl Export EXX';
UPDATE products SET image = 'images/products/Korg Minilogue XD.webp' WHERE name = 'Korg Minilogue XD';
UPDATE products SET image = 'images/products/Yamaha PSR-E373.jpg' WHERE name = 'Yamaha PSR-E373';

-- Additional shop features.
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    unsubscribe_token CHAR(64) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contact_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    topic VARCHAR(80) NOT NULL DEFAULT 'Общий вопрос',
    message TEXT NOT NULL,
    product_id INT NULL,
    status ENUM('new', 'in_progress', 'closed') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_status_created (status, created_at),
    CONSTRAINT fk_contact_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS newsletter_campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    subject VARCHAR(140) NOT NULL,
    body TEXT NOT NULL,
    recipient_count INT NOT NULL DEFAULT 0,
    sent_count INT NOT NULL DEFAULT 0,
    status ENUM('sending', 'sent', 'partial', 'failed') NOT NULL DEFAULT 'sending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campaign_created (created_at),
    CONSTRAINT fk_campaign_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
