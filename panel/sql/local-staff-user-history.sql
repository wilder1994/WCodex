-- Solo Laragon. Historial de acciones sobre usuarios del panel.

CREATE TABLE IF NOT EXISTS staff_user_history (
  id int unsigned NOT NULL AUTO_INCREMENT,
  staff_user_id int unsigned NOT NULL,
  accion varchar(32) NOT NULL,
  detalle text NOT NULL,
  actor_id int unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY staff_user_history_staff_user_id (staff_user_id),
  KEY staff_user_history_actor_id (actor_id),
  CONSTRAINT staff_user_history_staff_user_id FOREIGN KEY (staff_user_id) REFERENCES staff_users (id),
  CONSTRAINT staff_user_history_actor_id FOREIGN KEY (actor_id) REFERENCES staff_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
