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

-- Add the avatar column only when upgrading a database that does not have it yet.
SET @avatar_column_exists = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'avatar_path'
);
SET @avatar_column_sql = IF(@avatar_column_exists = 0,
    'ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) NULL',
    'SELECT 1');
PREPARE avatar_column_statement FROM @avatar_column_sql;
EXECUTE avatar_column_statement;
DEALLOCATE PREPARE avatar_column_statement;

-- Demo administrator account (only added if the email is not already used).
INSERT INTO users (username, email, password, role)
SELECT 'Администратор', 'admin@musicshop.local', '$2y$10$/rJoze6crA1VrWbJUHauFOX7GZeUc.sx2rKs4MMfD/AKn2xo.wfRm', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@musicshop.local');

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    unsubscribe_token CHAR(64) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    topic VARCHAR(80) NOT NULL DEFAULT 'Общий вопрос',
    message TEXT NOT NULL,
    product_id INT NULL,
    status ENUM('new', 'in_progress', 'closed') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_status_created (status, created_at),
    CONSTRAINT fk_contact_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Keep old requests and allow new requests to be tied to signed-in accounts.
SET @request_user_column_exists = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'contact_requests' AND column_name = 'user_id'
);
SET @request_user_column_sql = IF(@request_user_column_exists = 0,
    'ALTER TABLE contact_requests ADD COLUMN user_id INT NULL AFTER id',
    'SELECT 1');
PREPARE request_user_column_statement FROM @request_user_column_sql;
EXECUTE request_user_column_statement;
DEALLOCATE PREPARE request_user_column_statement;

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

UPDATE products SET image = 'images/products/Fender Stratocaster.jpg' WHERE name = 'Fender Stratocaster';
UPDATE products SET image = 'images/products/Yamaha P-45.jpg' WHERE name = 'Yamaha P-45';
UPDATE products SET image = 'images/products/Roland TD-17KVX.webp' WHERE name = 'Roland TD-17KVX';
UPDATE products SET image = 'images/products/Casio SA-77.webp' WHERE name = 'Casio SA-77';
UPDATE products SET image = 'images/products/Ibanez RG550.jpg' WHERE name = 'Ibanez RG550';
UPDATE products SET image = 'images/products/Pearl Export EXX.jpg' WHERE name = 'Pearl Export EXX';
UPDATE products SET image = 'images/products/Korg Minilogue XD.webp' WHERE name = 'Korg Minilogue XD';
UPDATE products SET image = 'images/products/Yamaha PSR-E373.jpg' WHERE name = 'Yamaha PSR-E373';
