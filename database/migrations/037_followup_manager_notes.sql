-- 037: manager/supervisor notes on sales follow-ups, with an acknowledgement flow

CREATE TABLE IF NOT EXISTS followup_manager_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  followup_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  operator_id BIGINT UNSIGNED NULL,
  author_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status ENUM('open','done') NOT NULL DEFAULT 'open',
  response TEXT NULL,
  seen_at DATETIME NULL,
  done_at DATETIME NULL,
  done_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_fmn_followup (followup_id, created_at),
  KEY idx_fmn_operator (operator_id, status),
  KEY idx_fmn_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
