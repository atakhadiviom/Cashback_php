-- 038: SMS provider selection (ippanel | maxsms)

SET @__cb_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sms_settings' AND COLUMN_NAME = 'sms_provider'
);
SET @__cb_sql := IF(
  @__cb_exists = 0,
  'ALTER TABLE sms_settings ADD COLUMN sms_provider VARCHAR(20) NOT NULL DEFAULT ''ippanel'' AFTER sender_number',
  'DO 0'
);
PREPARE __cb_stmt FROM @__cb_sql;
EXECUTE __cb_stmt;
DEALLOCATE PREPARE __cb_stmt;
