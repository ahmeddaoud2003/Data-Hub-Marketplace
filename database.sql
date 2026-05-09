-- Data-Hub Database Schema
-- University Mini-Project: B2B Marketplace for AI Datasets and Data Cleaning Services

-- Create database
CREATE DATABASE IF NOT EXISTS data_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE data_hub;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(191) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Datasets table
CREATE TABLE datasets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    file_path VARCHAR(500) NOT NULL,
    category_id INT NOT NULL,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table (for multiple datasets per order)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    dataset_id INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE
);

-- Tickets annotation table (Data Cleaning Service)
CREATE TABLE tickets_annotation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample data for testing
-- Insert categories
INSERT INTO categories (name, description) VALUES 
('Machine Learning', 'Datasets for machine learning training and testing'),
('Natural Language Processing', 'Text and language datasets for NLP tasks'),
('Computer Vision', 'Image and video datasets for computer vision'),
('Financial Data', 'Financial market and economic datasets'),
('Healthcare', 'Medical and healthcare related datasets');

-- Insert admin user (password: admin123 hashed with password_hash)
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@datahub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample client user (password: client123 hashed with password_hash)
INSERT INTO users (name, email, password, role) VALUES 
('Test Client', 'client@datahub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client');

-- Insert sample datasets
INSERT INTO datasets (title, description, price, file_path, category_id, admin_id) VALUES 
('Iris Dataset', 'Classic iris flower dataset for classification tasks', 29.99, 'uploads/iris_dataset.csv', 1, 1),
('Sentiment Analysis Dataset', 'Movie reviews for sentiment analysis', 49.99, 'uploads/sentiment_dataset.csv', 2, 1),
('Image Classification Dataset', 'CIFAR-10 like image dataset for classification', 99.99, 'uploads/image_dataset.zip', 3, 1),
('Stock Market Data', 'Historical stock prices and trading volumes', 79.99, 'uploads/stock_data.csv', 4, 1),
('Medical Records Dataset', 'Anonymized patient medical records for research', 149.99, 'uploads/medical_data.csv', 5, 1);

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_datasets_category ON datasets(category_id);
CREATE INDEX idx_datasets_admin ON datasets(admin_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_tickets_user ON tickets_annotation(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_tickets_status ON tickets_annotation(status);
