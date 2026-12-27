-- Solo Laragon. No aplicar en producción.

ALTER TABLE customers
  ADD COLUMN latitude decimal(10,7) NULL AFTER department,
  ADD COLUMN longitude decimal(10,7) NULL AFTER latitude;
