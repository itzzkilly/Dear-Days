CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  avatar VARCHAR(255) DEFAULT NULL,
  temporary_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  bio VARCHAR(500),
  birthday DATE NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_preferences (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  theme VARCHAR(40) DEFAULT 'sunny-meadow',
  mode VARCHAR(10) DEFAULT 'light',
  accent VARCHAR(7) DEFAULT '#7d9b53',
  background VARCHAR(7) DEFAULT '#fffbea',
  font_family VARCHAR(80) DEFAULT 'Nunito',
  font_size TINYINT UNSIGNED DEFAULT 16,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  title VARCHAR(180) NOT NULL,
  content TEXT,
  mood VARCHAR(30),
  tags VARCHAR(500),
  theme VARCHAR(40) DEFAULT 'sunny-meadow',
  background VARCHAR(7) DEFAULT '#fff8c9',
  font_family VARCHAR(80) DEFAULT 'Nunito',
  font_size TINYINT UNSIGNED DEFAULT 16,
  text_color VARCHAR(7) DEFAULT '#4b4358',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_journal_user_date (user_id, entry_date),
  FULLTEXT idx_journal_search (title, content)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  journal_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  caption VARCHAR(255),
  sort_order INT UNSIGNED DEFAULT 0,
  FOREIGN KEY (journal_id) REFERENCES journal_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS journal_themes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  background VARCHAR(7) NOT NULL,
  accent VARCHAR(7) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT,
  event_date DATE NOT NULL,
  end_date DATE NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  location VARCHAR(255),
  category VARCHAR(60) DEFAULT 'Personal',
  color VARCHAR(7) DEFAULT '#7d9b53',
  reminder_minutes INT UNSIGNED DEFAULT 30,
  recurrence VARCHAR(30) DEFAULT 'none',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_events_user_date (user_id, event_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT,
  due_date DATE NULL,
  due_end_date DATE NULL,
  due_time TIME NULL,
  priority ENUM('low','medium','high') DEFAULT 'medium',
  category VARCHAR(60) DEFAULT 'Personal',
  is_completed TINYINT(1) DEFAULT 0,
  reminder_minutes INT UNSIGNED DEFAULT 30,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_tasks_user_due (user_id, due_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  message VARCHAR(500),
  link VARCHAR(255),
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read (user_id, is_read)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  username_or_email VARCHAR(190),
  status ENUM('pending','processing','resolved') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolved_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mood_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  mood_date DATE NOT NULL,
  mood VARCHAR(30) NOT NULL,
  note VARCHAR(500),
  UNIQUE KEY unique_mood_day (user_id, mood_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS countdowns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  target_date DATE NOT NULL,
  color VARCHAR(7) DEFAULT '#7d9b53',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  details VARCHAR(500),
  ip_address VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO journal_themes (id, name, slug, background, accent) VALUES
(1,'Pastel Dreams','pastel-dreams','#fffaf5','#9e7bb5'),
(2,'Vintage Diary','vintage-diary','#f4ead4','#a66e55'),
(3,'Pink Blossom','pink-blossom','#fff1f5','#e8899f'),
(4,'Blue Skies','blue-skies','#eef7ff','#72a8d8'),
(5,'Matcha Moments','matcha-moments','#f2f5e8','#82966a'),
(6,'Lavender Fields','lavender-fields','#f5f1ff','#9c84c4'),
(7,'Midnight Thoughts','midnight-thoughts','#25243a','#aaa2cb'),
(8,'Minimalist Notes','minimalist-notes','#ffffff','#6f6a78');

INSERT IGNORE INTO journal_themes (id, name, slug, background, accent) VALUES
(9,'Sunny Meadow','sunny-meadow','#fff8c9','#7d9b53');

ALTER TABLE user_preferences
  MODIFY theme VARCHAR(40) DEFAULT 'sunny-meadow',
  MODIFY accent VARCHAR(7) DEFAULT '#7d9b53',
  MODIFY background VARCHAR(7) DEFAULT '#fffbea';

UPDATE user_preferences
SET theme='sunny-meadow', accent='#7d9b53', background='#fffbea'
WHERE theme='pastel-dreams' AND accent='#9e7bb5' AND background='#f8f5fb';

ALTER TABLE events ADD COLUMN IF NOT EXISTS end_date DATE NULL AFTER event_date;
ALTER TABLE tasks ADD COLUMN IF NOT EXISTS due_end_date DATE NULL AFTER due_date;
