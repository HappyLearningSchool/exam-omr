# EXM-01A · Guía de validación posterior a la implementación

Ejecutar desde la raíz en un entorno de prueba desechable con PHP compatible, Composer, Node y npm compatibles con Vite, dependencias bloqueadas y las suites previstas ya implementadas. No ejecutar estas instrucciones como parte de la preparación documental.

1. Instalar dependencias sin scripts de inicialización que modifiquen el entorno: `composer install --no-scripts` y `npm ci --ignore-scripts`. Preparar el descubrimiento de paquetes Laravel en el entorno aislado con `php artisan package:discover`.
2. Verificar antes de toda escritura que no exista configuración cacheada ni `OMR_PG_AUDIT_URL`, que el entorno efectivo sea `testing`, la conexión SQLite `:memory:` y la URL de base vacía. La suite debe abortar antes de `RefreshDatabase` si falla cualquier comprobación. Sin servicios externos, secretos, migraciones manuales ni `.env` de desarrollo. Usar clave de sesión efímera y fixtures solo dentro del proceso.
3. Ejecutar las suites específicas, comprobando que cada una descubre y ejecuta pruebas:

```text
php vendor/bin/phpunit tests/Unit/Exams
php vendor/bin/phpunit tests/Feature/Exams
npm run test:exams
npm run build
php vendor/bin/pint --test
```

4. Comprobar las evidencias según el [contrato](contracts/exam-drafts.md) y [modelo](data-model.md):

| Caso | Escenario y resultado esperado |
|---|---|
| A1 | Con sesión docente sintética, lista vacía y contexto simulado, crear cabecera y recuperarla en otra petición. Ninguna solicitud HTTP externa. |
| A2 | Agregar dos ítems, editar, mover el segundo al inicio, guardar y recargar. Mismos campos y orden, sin operaciones de banco ni emisión. |
| A3 | Enviar par no permitido, lista inválida e ID duplicado o ajeno. Simular fallo tras escribir cabecera. Comparar estado previo y posterior: sin cambios parciales. |
| A4 | Probar visitante, acceso revocado, vínculo ausente y segundo docente de la misma u otra institución; comprobar listado, lectura y escritura por URL directa. |
| A5 | Montar el editor con props sintéticas, provocar error de campo, corregir y guardar. El error preserva contenido, el éxito procede de la respuesta de Laravel y la vista reabierta refleja los datos. |

Registrar casos, resultados, revisión de cambios y límites. Un resultado en SQLite no valida concurrencia PostgreSQL ni autoriza integración real.

## Evidencia de T023 · 16/12/2026

[Matriz y dictamen](../../docs/trazabilidad-exm-01a.md) sobre la [revalidación T022](../../docs/validacion-integral-exm-01a.md#resultado-de-la-segunda-ejecución): **aprobado con observaciones para EXM-01A aislado**. Pasaron 40 pruebas PHP (480 aserciones) y 5 Vue. La suite general incluye esas pruebas: 77 satisfactorias, 0 fallidas y 17 omitidas de 94.

| Caso | Evidencia contrastada | Límite |
|---|---|---|
| A1 | `DraftContractTest`, `DraftPersistenceTest`, `IsolationTest` y `Drafts.test.js`: lista, contexto, cabecera vacía, recuperación y ausencia de llamadas externas. | Pares académicos sintéticos. |
| A2 | `DraftItemsTest`, `DraftItemIdentityTest`, `DraftPersistenceTest` y Vue: edición, normalización, reordenación y reenvío sin duplicar ni usar banco. | Ítems mutables; sin instantáneas ni emisión. |
| A3 | `DraftContractTest`, `DraftAccessTest`, `DraftItemsTest` y `DraftPersistenceTest`: validación y reversión. T022 también probó el fallo al insertar el evento final. | M-01: faltan bloqueos, permisos y concurrencia en PostgreSQL desechable. |
| A4 | `DraftAccessTest` e `IsolationTest`: sesión, vínculo, institución, revocación, ámbito de recursos y denegación de escrituras ajenas. | No acredita altas reales ni integración institucional. |
| A5 | `DraftContractTest` y `DraftPersistenceTest` verifican HTTP y recuperación; `Drafts.test.js` comprueba error, conservación de cambios y confirmación con transporte simulado. | M-02: falta ejecutar la secuencia real en navegador, incluida la sesión y CSRF. |

M-01 y M-02 permanecen abiertas. No bloquean la revisión técnica aislada; limitan la aceptación a las capas probadas. GOV-01 sigue abierto.
