-- Solo Laragon. No aplicar en producción.

ALTER TABLE customers
  ADD COLUMN logo_path varchar(255) NULL AFTER department,
  ADD COLUMN field_sheet_intro text NULL AFTER logo_path,
  ADD COLUMN party_type varchar(20) NULL AFTER field_sheet_intro;
