-- Создание базы данных
CREATE DATABASE IF NOT EXISTS api_db;
USE api_db;

-- Таблица для API ключей
CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(255) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Таблица проектов
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Вставка тестового API ключа
INSERT IGNORE INTO api_keys (api_key, user_id, is_active) 
VALUES ('test_key_12345', 1, TRUE);

-- Вставка тестовых проектов
INSERT IGNORE INTO projects (name, description, start_date, end_date) VALUES
('Company Website', 'Development of a corporate website with content management system', '2024-01-15', '2024-06-30'),
('Mobile Application', 'Creation of a cross-platform mobile application for iOS and Android', '2024-02-01', '2024-08-15'),
('Analytics System', 'Development of a system for collecting and analyzing user data', '2024-03-10', '2024-09-20');