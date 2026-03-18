CREATE DATABASE IF NOT EXISTS schoolcalendar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE schoolcalendar;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  -- Issue #19: name, slug, colour are NOT NULL (slug/name already were, colour was NOT NULL with default - confirmed)
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  colour VARCHAR(20) NOT NULL DEFAULT '#2f54eb',
  description TEXT,
  visible_by_default TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 100,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  -- Issue #19: title, display_type, visibility explicitly NOT NULL
  title VARCHAR(255) NOT NULL,
  short_title VARCHAR(100),
  description TEXT,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  all_day TINYINT(1) NOT NULL DEFAULT 1,
  category_id INT NOT NULL,
  display_type ENUM('single_day','date_range','recurring_annual') NOT NULL DEFAULT 'single_day',
  visibility ENUM('public','private') NOT NULL DEFAULT 'public',
  location_or_notes TEXT,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Issue #13: Add missing indexes for performance
CREATE INDEX IF NOT EXISTS idx_events_category_id ON events(category_id);
CREATE INDEX IF NOT EXISTS idx_events_dates ON events(start_date, end_date);
CREATE INDEX IF NOT EXISTS idx_categories_slug ON categories(slug);
CREATE INDEX IF NOT EXISTS idx_events_active ON events(is_active, visibility);
