-- 032: scheduled club campaigns (time-based reminder or discount-code broadcast)

CREATE TABLE IF NOT EXISTS club_campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  discount_code VARCHAR(64) NULL,
  scheduled_at DATETIME NOT NULL,
  repeat_rule ENUM('once','weekly','monthly') NOT NULL DEFAULT 'once',
  filters TEXT NULL,
  status ENUM('scheduled','planned','sent','canceled') NOT NULL DEFAULT 'scheduled',
  recipients_count INT UNSIGNED NOT NULL DEFAULT 0,
  planned_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_planned_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_club_campaign_due (status, scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
