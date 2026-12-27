-- Solo Laragon. Asignación de empresas a usuarios del panel.
-- La tabla previa staff_grants (grant_key) no se usaba y estaba vacía.

DROP TABLE IF EXISTS staff_grants;

CREATE TABLE staff_grants (
  id int unsigned NOT NULL AUTO_INCREMENT,
  staff_user_id int unsigned NOT NULL,
  customer_id int unsigned NOT NULL,
  created_at datetime DEFAULT NULL,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY staff_grants_user_customer (staff_user_id, customer_id),
  KEY staff_grants_customer_id (customer_id),
  CONSTRAINT staff_grants_staff_user_id FOREIGN KEY (staff_user_id) REFERENCES staff_users (id),
  CONSTRAINT staff_grants_customer_id FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
