-- Solo Laragon. Amplía las cuentas del panel. No modifica usuarios de subdominio.

ALTER TABLE staff_users
  ADD COLUMN document_type varchar(8) NULL AFTER name,
  ADD COLUMN document_number varchar(30) NULL AFTER document_type,
  ADD COLUMN support_email varchar(180) NULL AFTER email;

ALTER TABLE staff_users
  ADD UNIQUE KEY staff_users_document (document_type, document_number),
  ADD UNIQUE KEY staff_users_support_email (support_email);
