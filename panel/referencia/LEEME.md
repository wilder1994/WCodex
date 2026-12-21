# Borrador del panel corporativo

Copia de referencia tomada de Zentra el 15 de diciembre de 2026. No es un sitio publicado.

- No tiene `.env`, ni vhost, ni base de datos, ni usuario MySQL.
- No está conectado a `zentra`, `arzen` ni `napoles`.
- El código vivo de Zentra no se modificó. La comprobación fue el mismo sha256 de `routes/modules/admin.php` y de `CompanyController.php` antes y después de copiar.
- Los servicios en `referencia/app/Services/Tenant` escriben empresas en la base de Zentra. Quedan solo como lectura de código. No se ejecutan desde aquí.
