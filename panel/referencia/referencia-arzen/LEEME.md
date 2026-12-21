# Referencia del admin de Arzen

Copia de lectura tomada de `/home/wcodex-arzen/htdocs/arzen.wcodex.cloud` el 15 de diciembre de 2026.

No tiene `.env`, ni vhost, ni conexión a las bases `arzen` o `napoles`. El código de producción no se modificó: el sha256 de `CompanySettingsController.php` y de `LicenseController.php` quedó igual.

Nápoles no está copiado aquí. Es otra instalación del mismo programa, con su propio directorio, su vhost y su base `napoles`. `CompanySettingsController.php` es idéntico en ambos directorios.
