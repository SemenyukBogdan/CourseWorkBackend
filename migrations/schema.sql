-- ============================================================
-- Система автоматичного нагадування про події
-- Скрипт створення бази даних та таблиць
-- ============================================================

CREATE DATABASE IF NOT EXISTS event_reminder
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE event_reminder;

-- ============================================================
-- Таблиця користувачів
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL COMMENT 'Хеш пароля (bcrypt)',
    role            ENUM('user', 'admin') DEFAULT 'user',
    avatar          VARCHAR(255) DEFAULT NULL,
    timezone        VARCHAR(50) DEFAULT 'Europe/Kyiv',
    email_notifications TINYINT(1) DEFAULT 1 COMMENT 'Чи отримувати email-нагадування',
    is_active       TINYINT(1) DEFAULT 1,
    last_login_at   DATETIME DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Таблиця категорій подій
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(100) NOT NULL,
    color           VARCHAR(7) DEFAULT '#667eea' COMMENT 'HEX-колір категорії',
    icon            VARCHAR(50) DEFAULT 'calendar' COMMENT 'Назва іконки',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    UNIQUE KEY uq_user_category (user_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Таблиця подій
-- ============================================================
CREATE TABLE IF NOT EXISTS events (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    category_id     INT UNSIGNED DEFAULT NULL,
    title           VARCHAR(255) NOT NULL,
    description     TEXT DEFAULT NULL,
    event_date      DATETIME NOT NULL COMMENT 'Дата та час початку події',
    end_date        DATETIME DEFAULT NULL COMMENT 'Дата та час завершення',
    location        VARCHAR(255) DEFAULT NULL,
    priority        ENUM('low', 'medium', 'high') DEFAULT 'medium',
    status          ENUM('upcoming', 'completed', 'cancelled') DEFAULT 'upcoming',
    is_recurring    TINYINT(1) DEFAULT 0,
    recurrence_type ENUM('daily', 'weekly', 'monthly', 'yearly') DEFAULT NULL,
    recurrence_end  DATE DEFAULT NULL COMMENT 'Кінцева дата повторення',
    color           VARCHAR(7) DEFAULT NULL COMMENT 'Індивідуальний колір події',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_event_date (event_date),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_category_id (category_id),
    INDEX idx_user_date (user_id, event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Таблиця нагадувань
-- ============================================================
CREATE TABLE IF NOT EXISTS reminders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id        INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    remind_at       DATETIME NOT NULL COMMENT 'Час відправки нагадування',
    type            ENUM('email', 'web', 'both') DEFAULT 'both',
    is_sent         TINYINT(1) DEFAULT 0,
    sent_at         DATETIME DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_remind_at (remind_at),
    INDEX idx_is_sent (is_sent),
    INDEX idx_event_id (event_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Таблиця сповіщень (веб-нотифікації)
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    event_id        INT UNSIGNED DEFAULT NULL,
    title           VARCHAR(255) NOT NULL,
    message         TEXT DEFAULT NULL,
    type            ENUM('reminder', 'system', 'info') DEFAULT 'reminder',
    is_read         TINYINT(1) DEFAULT 0,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Таблиця логів дій (аудит)
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED DEFAULT NULL,
    action          VARCHAR(100) NOT NULL COMMENT 'Тип дії (login, create_event, тощо)',
    entity_type     VARCHAR(50) DEFAULT NULL COMMENT 'Тип сутності (event, user, category)',
    entity_id       INT UNSIGNED DEFAULT NULL,
    details         JSON DEFAULT NULL COMMENT 'Додаткові деталі дії',
    ip_address      VARCHAR(45) DEFAULT NULL,
    user_agent      VARCHAR(500) DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Початкові дані: адміністратор
-- Пароль: admin123 (хеш bcrypt)
-- ============================================================
INSERT INTO users (name, email, password, role) VALUES
('Адміністратор', 'admin@eventreminder.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================================
-- Стандартні категорії для адміністратора
-- ============================================================
INSERT INTO categories (user_id, name, color, icon) VALUES
(1, 'Робота',       '#4CAF50', 'briefcase'),
(1, 'Навчання',     '#2196F3', 'book'),
(1, 'Особисте',     '#FF9800', 'heart'),
(1, 'Здоров\'я',    '#f44336', 'activity'),
(1, 'Подорожі',     '#9C27B0', 'map-pin'),
(1, 'Зустрічі',     '#00BCD4', 'users');

-- ============================================================
-- Тестові події
-- ============================================================
INSERT INTO events (user_id, category_id, title, description, event_date, end_date, location, priority, status) VALUES
(1, 1, 'Нарада з командою', 'Щотижнева нарада по статусу проекту', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY), 'Офіс, кім. 305', 'high', 'upcoming'),
(1, 2, 'Захист курсової роботи', 'Презентація та демонстрація проекту', DATE_ADD(NOW(), INTERVAL 7 DAY), NULL, 'Аудиторія 412', 'high', 'upcoming'),
(1, 3, 'День народження друга', 'Не забути купити подарунок!', DATE_ADD(NOW(), INTERVAL 3 DAY), NULL, 'Ресторан "Київ"', 'medium', 'upcoming'),
(1, 4, 'Візит до лікаря', 'Плановий огляд', DATE_ADD(NOW(), INTERVAL 5 DAY), NULL, 'Поліклініка №2', 'medium', 'upcoming'),
(1, 6, 'Зустріч з замовником', 'Обговорення вимог до нового модуля', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY), 'Online (Zoom)', 'high', 'upcoming');

-- ============================================================
-- Тестові нагадування
-- ============================================================
INSERT INTO reminders (event_id, user_id, remind_at, type) VALUES
(1, 1, DATE_ADD(NOW(), INTERVAL 23 HOUR), 'both'),
(2, 1, DATE_ADD(NOW(), INTERVAL 6 DAY), 'email'),
(3, 1, DATE_ADD(NOW(), INTERVAL 2 DAY), 'web'),
(4, 1, DATE_ADD(NOW(), INTERVAL 4 DAY), 'both'),
(5, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), 'both');
