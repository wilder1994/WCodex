CREATE TABLE IF NOT EXISTS landing_carousel_slides (
  id int unsigned NOT NULL AUTO_INCREMENT,
  sort_order int NOT NULL DEFAULT 0,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  media_type varchar(16) NOT NULL DEFAULT 'video',
  media_url varchar(500) NOT NULL,
  poster_url varchar(500) DEFAULT NULL,
  kicker varchar(120) DEFAULT NULL,
  title varchar(180) NOT NULL,
  body text,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY landing_carousel_slides_order (is_active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
