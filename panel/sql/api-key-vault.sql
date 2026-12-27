CREATE TABLE IF NOT EXISTS api_key_vault (
  id int unsigned NOT NULL AUTO_INCREMENT,
  zentra_key_id int unsigned NOT NULL,
  customer_id int unsigned NULL,
  token_encrypted text NOT NULL,
  token_hint varchar(12) NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY api_key_vault_zentra_key (zentra_key_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
