
-- v6 migration (beta)
ALTER TABLE categories MODIFY stage_type VARCHAR(64) NOT NULL DEFAULT 'other';
ALTER TABLE competitors ADD COLUMN start_number INT NULL;
ALTER TABLE branding 
  ADD COLUMN brand_color1 VARCHAR(7) NULL,
  ADD COLUMN brand_color2 VARCHAR(7) NULL,
  ADD COLUMN brand_color3 VARCHAR(7) NULL,
  ADD COLUMN logo_header_w VARCHAR(16) NULL, ADD COLUMN logo_header_h VARCHAR(16) NULL,
  ADD COLUMN logo_platform_w VARCHAR(16) NULL, ADD COLUMN logo_platform_h VARCHAR(16) NULL,
  ADD COLUMN logo_display_w VARCHAR(16) NULL, ADD COLUMN logo_display_h VARCHAR(16) NULL;
CREATE TABLE IF NOT EXISTS dance_styles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(64) NOT NULL,
  slug VARCHAR(64) NOT NULL UNIQUE,
  is_custom TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE categories ADD COLUMN dance_style_id INT NULL, ADD FOREIGN KEY (dance_style_id) REFERENCES dance_styles(id) ON DELETE SET NULL;
CREATE TABLE IF NOT EXISTS category_judges (
  category_id INT NOT NULL,
  judge_id INT NOT NULL,
  PRIMARY KEY (category_id, judge_id),
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  FOREIGN KEY (judge_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS heats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(64) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS heat_competitors (
  heat_id INT NOT NULL,
  competitor_id INT NOT NULL,
  position INT NOT NULL DEFAULT 0,
  PRIMARY KEY (heat_id, competitor_id),
  FOREIGN KEY (heat_id) REFERENCES heats(id) ON DELETE CASCADE,
  FOREIGN KEY (competitor_id) REFERENCES competitors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE users ADD COLUMN is_head_judge TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS x_tiebreak_decisions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  decided_by INT NOT NULL,
  decided_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS x_tiebreak_items (
  decision_id INT NOT NULL,
  competitor_id INT NOT NULL,
  priority INT NOT NULL,
  PRIMARY KEY(decision_id, competitor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
