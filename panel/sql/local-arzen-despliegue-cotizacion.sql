-- Solo Laragon. No aplicar en producción.
-- El despliegue inicial de Arzen deja de ser un plan cobrable.
-- El monto queda como referencia de cotización.

UPDATE plans
SET is_active = 0,
    updated_at = NOW()
WHERE code = 'arzen-deploy';
