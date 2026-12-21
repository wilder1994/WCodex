-- Solo Laragon. No aplicar en producción.

ALTER TABLE customers
  ADD COLUMN address varchar(255) NULL AFTER city,
  ADD COLUMN department varchar(120) NULL AFTER address;

ALTER TABLE source_links
  ADD COLUMN customer_id int unsigned NULL AFTER product_id,
  ADD KEY source_links_customer_id (customer_id);

CREATE TABLE IF NOT EXISTS customer_sync_log (
  id int unsigned NOT NULL AUTO_INCREMENT,
  customer_id int unsigned NOT NULL,
  source_database varchar(64) NOT NULL,
  source_table varchar(64) NOT NULL,
  source_key varchar(64) NOT NULL,
  direction varchar(16) NOT NULL,
  fields_json text NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY customer_sync_log_customer_id (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS api_requests (
  id int unsigned NOT NULL AUTO_INCREMENT,
  customer_id int unsigned NULL,
  source_database varchar(64) NOT NULL DEFAULT 'zentra',
  source_company_id varchar(64) NOT NULL,
  company_name varchar(180) NOT NULL,
  requested_by_name varchar(180) NOT NULL,
  requested_by_email varchar(180) NOT NULL,
  name varchar(120) NOT NULL,
  user_mode varchar(16) NOT NULL,
  user_id int unsigned NULL,
  new_user_name varchar(120) NULL,
  new_user_email varchar(190) NULL,
  client_ids_json text NULL,
  abilities_json text NOT NULL,
  expires_at datetime NULL,
  status varchar(24) NOT NULL,
  delivery_channel varchar(24) NULL,
  zentra_key_id int unsigned NULL,
  token_hint varchar(12) NULL,
  review_note varchar(255) NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY api_requests_status (status),
  KEY api_requests_company (source_company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
