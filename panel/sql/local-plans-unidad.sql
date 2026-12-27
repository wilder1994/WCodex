-- Solo Laragon. No aplicar en producción.

ALTER TABLE plans
  ADD COLUMN billing_unit varchar(32) NULL AFTER billing_cycle,
  ADD COLUMN price_per_unit_cents int NULL AFTER billing_unit;

UPDATE plans
SET billing_unit = 'arma',
    price_per_unit_cents = 200000,
    updated_at = NOW()
WHERE code = 'arzen-arma-mes';

UPDATE plans
SET billing_unit = 'arma',
    price_per_unit_cents = 1992000,
    updated_at = NOW()
WHERE code = 'arzen-arma-ano';
