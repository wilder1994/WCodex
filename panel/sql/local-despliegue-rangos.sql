-- Solo Laragon. No aplicar en producción.
-- El despliegue inicial queda como referencia de cotización.
-- Platino usa el 100% de este monto; Bronce, Plata y Oro usan una fracción.

UPDATE plans
SET name = 'Despliegue inicial',
    price_cents = 1000000000,
    billing_cycle = 'once',
    billing_unit = NULL,
    price_per_unit_cents = NULL,
    is_active = 0,
    updated_at = NOW()
WHERE code = 'arzen-deploy';

INSERT INTO plans (
    product_id, code, name, plan_type, price_cents, currency, duration_days,
    billing_cycle, billing_unit, price_per_unit_cents, is_active, created_at, updated_at
)
SELECT 3, 'forjatech-deploy', 'Despliegue inicial', 'standard', 1000000000, 'COP', NULL,
       'once', NULL, NULL, 0, NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM plans WHERE code = 'forjatech-deploy'
);
