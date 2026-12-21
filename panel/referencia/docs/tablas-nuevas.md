# Tablas nuevas, solo en una base futura `wcodex`

Ninguna de estas tablas se crea en esta fase. No van dentro de `zentra`, `arzen` ni `napoles`.

- `panel_users`: ingreso del panel. No usa la tabla `users` de Zentra.
- `products`: zentra, arzen, forjatech.
- `installations`: apunta por nombre de base y id de origen (`zentra` + id de `security_companies`, `arzen` o `napoles` como instalación única). Sin llave foránea hacia esas bases.
- `plan_catalog`: precios de venta del panel. No sustituye `pricing_settings` de Zentra.
- `sales_quotes`: propuestas y cotizaciones hechas en el panel. No escribe `commercial_payments`.
- `support_grants`: qué usuario del panel puede ver qué instalación. La entrada de soporte real sigue en Zentra hasta una fase posterior.

Lectura futura, todavía no configurada: un usuario MySQL con solo `SELECT` sobre `zentra`, `arzen` y `napoles`.
