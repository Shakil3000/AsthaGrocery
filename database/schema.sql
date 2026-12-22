-- ============================================================================
-- Astha Grocery - MySQL Database Schema
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `astha_grocery`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `astha_grocery`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (customers & admins)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(120) NOT NULL,
    `email`         VARCHAR(160) NOT NULL,
    `phone`         VARCHAR(30)  DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `address`       TEXT         DEFAULT NULL,
    `role`          ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `slug`        VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `image_url`   VARCHAR(255) DEFAULT NULL,
    `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Products
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
    `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `category_id`    INT UNSIGNED  NOT NULL,
    `name`           VARCHAR(160)  NOT NULL,
    `slug`           VARCHAR(180)  NOT NULL,
    `description`    TEXT          DEFAULT NULL,
    `unit`           VARCHAR(40)   NOT NULL DEFAULT '1 kg',
    `price`          DECIMAL(10,2) NOT NULL,
    `discount_price` DECIMAL(10,2) DEFAULT NULL,
    `stock_qty`      INT           NOT NULL DEFAULT 0,
    `image_url`      VARCHAR(255)  DEFAULT NULL,
    `is_daily_deal`  TINYINT(1)    NOT NULL DEFAULT 0,
    `is_best_seller` TINYINT(1)    NOT NULL DEFAULT 0,
    `is_active`      TINYINT(1)    NOT NULL DEFAULT 1,
    `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_slug` (`slug`),
    KEY `idx_products_category_active` (`category_id`, `is_active`),
    KEY `idx_products_daily_deal` (`is_daily_deal`, `is_active`),
    KEY `idx_products_best_seller` (`is_best_seller`, `is_active`),
    KEY `idx_products_name` (`name`),
    CONSTRAINT `fk_products_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Persistent Cart Items (logged-in users; guests use PHP session)
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity`   INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cart_user_product` (`user_id`, `product_id`),
    KEY `idx_cart_product` (`product_id`),
    CONSTRAINT `fk_cart_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_cart_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Orders (Cash on Delivery)
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`          INT UNSIGNED  NOT NULL,
    `order_number`     VARCHAR(40)   NOT NULL,
    `customer_name`    VARCHAR(120)  NOT NULL,
    `customer_phone`   VARCHAR(30)   NOT NULL,
    `delivery_address` TEXT          NOT NULL,
    `notes`            TEXT          DEFAULT NULL,
    `payment_method`   ENUM('cod')   NOT NULL DEFAULT 'cod',
    `subtotal`         DECIMAL(10,2) NOT NULL,
    `delivery_fee`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount`     DECIMAL(10,2) NOT NULL,
    `status`           ENUM('pending', 'confirmed', 'processing', 'out_for_delivery', 'delivered', 'cancelled')
                       NOT NULL DEFAULT 'pending',
    `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_number` (`order_number`),
    KEY `idx_orders_user_created` (`user_id`, `created_at`),
    KEY `idx_orders_status` (`status`),
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Order Line Items (snapshot of product name & price at checkout time)
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `order_id`     INT UNSIGNED  NOT NULL,
    `product_id`   INT UNSIGNED  DEFAULT NULL,
    `product_name` VARCHAR(160)  NOT NULL,
    `unit_price`   DECIMAL(10,2) NOT NULL,
    `quantity`     INT UNSIGNED  NOT NULL,
    `line_total`   DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    KEY `idx_order_items_product` (`product_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
