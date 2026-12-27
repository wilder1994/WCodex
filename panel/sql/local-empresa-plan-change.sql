-- Local only. Plan change state for WCodex company fichas.
CREATE TABLE IF NOT EXISTS company_plan_state (
  customer_id int unsigned NOT NULL,
  product_code varchar(32) NOT NULL,
  plan_key varchar(64) NOT NULL,
  metal varchar(20) NOT NULL,
  quantity int NOT NULL,
  billing_cycle varchar(16) NOT NULL,
  price_cents int NOT NULL,
  starts_on date NULL,
  ends_on date NULL,
  scheduled_plan_key varchar(64) NULL,
  scheduled_metal varchar(20) NULL,
  scheduled_quantity int NULL,
  scheduled_cycle varchar(16) NULL,
  scheduled_price_cents int NULL,
  scheduled_on date NULL,
  scheduled_when varchar(20) NULL,
  seats_json text NULL,
  scheduled_seats_json text NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS company_plan_changes (
  id int unsigned NOT NULL AUTO_INCREMENT,
  customer_id int unsigned NOT NULL,
  action varchar(32) NOT NULL,
  product_code varchar(32) NOT NULL,
  plan_key varchar(64) NOT NULL,
  metal varchar(20) NOT NULL,
  quantity int NOT NULL,
  billing_cycle varchar(16) NOT NULL,
  price_cents int NOT NULL,
  apply_when varchar(20) NOT NULL,
  effective_on date NOT NULL,
  applied tinyint(1) NOT NULL,
  seats_json text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY company_plan_changes_customer (customer_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
