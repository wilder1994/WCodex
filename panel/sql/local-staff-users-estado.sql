ALTER TABLE staff_users
  ADD COLUMN is_archived tinyint(1) NOT NULL DEFAULT 0 AFTER is_active;

UPDATE staff_users SET is_archived = 1 WHERE is_active = 0;
