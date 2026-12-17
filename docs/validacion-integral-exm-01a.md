# EXM-01A · Validación integral T022

**16/12/2026 · `feature/exm-01a-drafts` · Dictamen vigente de T022: APROBADO CON OBSERVACIONES para el entorno sintético aislado.**

La primera ejecución se conserva como evidencia histórica. La [revalidación posterior](#revalidación-posterior) registra los cambios autorizados y sus resultados.

### Dictamen inicial: NO APROBADO

Se reprodujeron las **42 pruebas y 576 aserciones** del informe anterior. Una nueva regresión de identidad de ítem devuelve HTTP 500 y Composer informa de 27 avisos en seis paquetes. Ambos hallazgos bloquean T022. No se corrigió código ni se actualizaron dependencias. T022 y T023 permanecen pendientes. GOV-01 sigue abierto.

## Alcance y método

Se revisó el árbol de trabajo, incluidos los cambios sin confirmar y los archivos nuevos de intervenciones anteriores. Referencias: Constitución v1.0.0 (III–VII y X), [especificación](../specs/001-gestion-examenes-omr/spec.md) (EVX-01, FR-004, FR-007, FR-029, FR-030 y RNF-001), [plan](../specs/001-gestion-examenes-omr/plan.md), [modelo](../specs/001-gestion-examenes-omr/data-model.md), [contrato](../specs/001-gestion-examenes-omr/contracts/exam-drafts.md), [guía](../specs/001-gestion-examenes-omr/quickstart.md) y [tareas](../specs/001-gestion-examenes-omr/tasks.md).

Se revisaron dependencias y bloqueos, configuración PHPUnit/Vite, arranque Laravel, middleware, rutas, controlador, validación, módulo Exams, migración, plantilla Blade, entrada JS, páginas Vue, fixtures, protección de aislamiento y pruebas. Se usaron las dependencias instaladas tras T001–T021; no se reinstaló el entorno. La revisión se limita a QA de borradores, sin aceptación operativa ni revisión final T023.

## Ejecución y resultados

Comandos desde la raíz en PowerShell. Se usaron rutas temporales para los informes JUnit y la compilación.

```powershell
git branch --show-current
git status --short -uall
git diff --stat
git diff -- composer.json package.json bootstrap/app.php routes/web.php vite.config.js phpunit.xml resources/js/app.js
php vendor/bin/phpunit --do-not-cache-result --colors=never tests/Unit/Exams tests/Feature/Exams --log-junit "$env:TEMP/opencode/t022-exams.xml"
php vendor/bin/phpunit --do-not-cache-result --colors=never --display-skipped --log-junit "$env:TEMP/opencode/t022-general.xml"
npm run test:exams
php vendor/bin/phpunit --do-not-cache-result --colors=never "$env:TEMP/opencode/ExmT022ProbeTest.php"
php vendor/bin/phpunit --do-not-cache-result --colors=never --filter test_identity_format "$env:TEMP/opencode/ExmT022ProbeTest.php"
php vendor/bin/phpunit --do-not-cache-result --colors=never tests/Unit/Exams
php vendor/bin/phpunit --do-not-cache-result --colors=never tests/Feature/Exams
php vendor/bin/phpunit --do-not-cache-result --colors=never --display-skipped --log-junit "$env:TEMP/opencode/t022-final.xml"
npm run build -- --outDir "$env:TEMP/opencode/exm-t022-$([guid]::NewGuid())"
php vendor/bin/pint --test
composer validate --no-check-publish
composer audit
composer audit --locked --format=json
npm ls --depth=0
npm audit
git diff --check
git status --short
```

La ejecución general de Vitest usó `startVitest('test', [], {watch:false, run:true, silent:false, disableConsoleIntercept:true, setupFiles:['./tests/Frontend/Exams/t022-count.tmp.js']})` desde `node --input-type=module` con `vitest/node`. El contador temporal solo leyó `expect.getState().assertionCalls` en `afterEach`: 4 + 4 + 16 + 39 + 42 = 105. La configuración `vite.config.js` incluye `tests/Frontend/Exams/**/*.test.js`; el inventario encontró un único archivo de pruebas JS/TS. No se duplican casos entre ejecuciones generales, específicas y repeticiones.

| Suite final | Descubiertas | Pasan | Fallan | Omitidas | Aserciones |
|---|---:|---:|---:|---:|---:|
| DraftItemsTest | 8 | 8 | 0 | 0 | 13 |
| IsolationTest | 10 | 10 | 0 | 0 | 28 |
| DraftAccessTest | 9 | 9 | 0 | 0 | 129 |
| DraftContractTest | 8 | 8 | 0 | 0 | 200 |
| DraftPersistenceTest | 2 | 2 | 0 | 0 | 101 |
| DraftItemIdentityTest (nueva) | 1 | 0 | 1 | 0 | 3 |
| AcademicIntegrationTest | 26 | 26 | 0 | 0 | 167 |
| InstitutionalAccessTest | 19 | 6 | 0 | 13 | 84 |
| PostgresPasswordCustodyTest | 1 | 0 | 0 | 1 | 0 |
| PostgresRosterConcurrencyTest | 1 | 0 | 0 | 1 | 0 |
| PostgresTeacherAdministrationTest | 2 | 0 | 0 | 2 | 0 |
| **PHPUnit general** | **87** | **69** | **1** | **17** | **725** |
| Vitest · Drafts.test.js | 5 | 5 | 0 | 0 | 105 |
| **General PHP + Vue** | **92** | **74** | **1** | **17** | **830** |

- Antes de añadir la regresión: PHPUnit general 86 descubiertas, 69 satisfactorias, 17 omitidas y 722 aserciones. EXM-01A: 37 PHP / 471 aserciones y 5 Vue / 105. No se detectaron regresiones en los 32 casos heredados ejecutables de integración académica y acceso institucional.
- Tras incorporar la regresión: **EXM-01A 43 casos, 42 satisfactorios, 1 fallo y 579 aserciones**. Unit/Exams: 18/18 y 41 aserciones. Feature/Exams: 19/20 y 433. Se conserva el fallo, sin reducir aserciones ni deshabilitar pruebas.
- Sondas temporales adicionales: cuatro casos satisfactorios, 53 aserciones (esquema, fallo tardío, autorización/identidad e ID booleano). El caso adicional de ID textual falló y se conservó como prueba web en el repositorio. Estas sondas no se suman a los totales oficiales.

## Seguridad, aislamiento y persistencia

- Antes de escribir se cargó Laravel por PHP CLI con las variables de `phpunit.xml` y se invocó `IsolatedExamTestCase::assertIsolated`. Resultado: `testing`, `sqlite`, `:memory:`, URL vacía, sesión y caché `array`, cola `sync`, sin caché de configuración ni `OMR_PG_AUDIT_URL`. `PRAGMA database_list`: solo `main`, `file=""`; `PRAGMA foreign_keys=1`. Las pruebas de exámenes comprueban el destino antes de `RefreshDatabase`, restringen las conexiones a SQLite y bloquean HTTP no simulado. No se cambió esa protección.
- Usuarios, instituciones y pares académicos sintéticos. No se usaron cuentas reales, servicios académicos ni PostgreSQL. Los tests heredados simulan Cuaderno; Vue usa jsdom y sustituye el transporte Inertia. Las consultas a los registros de seguridad se hicieron fuera de las pruebas.
- Laravel comprueba sesión, acceso institucional, vínculo verificado vigente y par curso/asignatura. El listado y las búsquedas se acotan por propietario e institución. Visitante: login; contexto revocado o fuera de institución: 403; borrador ajeno o ausente: 404. Se probó lectura y escritura directa, revocación durante sesión, cambio de propietario, pares no autorizados e ítems de otro borrador. No se observó acceso cruzado. Las pruebas HTTP de Laravel no demuestran por sí mismas el comportamiento CSRF en un navegador real.
- `2026_12_15_000001_create_exam_drafts.php`: verificados en memoria cinco enlaces `RESTRICT` entre borradores, usuarios, instituciones, ítems y eventos; índice `(institution_id, owner_id, updated_at)` y unicidad `(draft_id, position)`. Una posición repetida generó la excepción esperada. `PRAGMA foreign_key_check` sin infracciones. Relaciones de propietario, institución e ítem al padre correctas. `down()` revisado estáticamente: rechaza tablas no vacías.
- Se guardó una cabecera vacía, se añadieron dos preguntas y se modificaron y reordenaron sin perder IDs. Una sonda combinó edición, inversión y alta de una tercera pregunta; posiciones finales 1, 2 y 3. Se rechazó una omisión de un ítem existente. El reenvío de una edición no duplicó el examen. El registro SQL y la revisión del módulo no mostraron lecturas ni escrituras de banco. `Http::assertNothingSent()` satisfactorio.
- `ExamDraftService.php:43–89`: transacción de cabecera, desplazamiento temporal de posiciones, escritura de ítems y evento. Se verificó reversión tras modificar cabecera y, por separado, al insertar el evento final. En el segundo caso se recuperó el formulario previo completo y solo quedó el evento de creación.
- Vite 7.3.8 compiló ambas páginas y los recursos en directorio temporal (aviso de salida fuera de la raíz). Pint global, `composer validate`, `npm ls` y `npm audit` satisfactorios; npm: 0 vulnerabilidades. `git diff --check` sin errores, con advertencia CRLF/LF preexistente en `checklists/requirements.md`. Tampoco se alteraron los documentos heredados no rastreados.

## Hallazgos y decisión

**CRÍTICO:** ninguno demostrado. **ALTO:** dos bloqueantes. **MEDIO:** dos limitaciones de cobertura. **BAJO:** una observación de configuración.

### A-01 · ALTO · Identidad no canónica produce HTTP 500 · Bloquea

En [SaveExamDraftRequest.php:32](../app/Http/Requests/SaveExamDraftRequest.php#L32) se admite una representación textual con signo de un ID entero existente. [DraftItems.php:22–29](../app/Modules/Exams/DraftItems.php#L22) verifica el entero convertido, pero conserva el valor original. [ExamDraftService.php:73–76](../app/Modules/Exams/ExamDraftService.php#L73) busca con la representación original y recibe `null`.

**Evidencia:** `php vendor/bin/phpunit --do-not-cache-result tests/Feature/Exams/DraftItemIdentityTest.php`. Al editar una pregunta propia con `id="+1"` en vez de `1`, la petición web obtuvo 500 (`Call to a member function draft() on null`, línea 76). La sonda JSON también obtuvo 500, con el formulario anterior intacto. Se esperaba rechazo controlado por campo o normalización consistente conservando la identidad. Riesgo: interrupción de la edición y ausencia del error recuperable previsto en el contrato. No se observó corrupción persistida ni acceso a otro profesor. Prueba de regresión conservada en rojo.

### A-02 · ALTO · Auditoría de Composer fallida · Bloquea

`composer audit` devolvió código 1 y `composer audit --locked --format=json` confirmó los avisos en `composer.lock`: **27 registros, 26 CVE distintos, 7 altos, 15 medios y 5 bajos**. Todos corresponden a Symfony **8.2.0** y fueron reportados el 16/12/2026. La rama 8.2 figura afectada antes de 8.2.2. El aviso 149630 se aplica a dos paquetes. Son distintos de los seis avisos anteriores de Laravel.

| Paquete `symfony/` | Altos | Medios | Bajos | CVE-2026-… |
|---|---:|---:|---:|---|
| error-handler | 0 | 1 | 0 | 149630 |
| http-foundation | 3 | 4 | 1 | 149628, 151726, 151222, 150267, 149601, 149622, 149603, 149602 |
| http-kernel | 1 | 6 | 1 | 151743, 150097, 149636, 149646, 149617, 149623, 149618, 149630 |
| mailer | 0 | 1 | 1 | 151733, 149610 |
| mime | 3 | 1 | 1 | 149608, 149606, 149607, 149604, 149605 |
| routing | 0 | 2 | 1 | 149620, 149619, 149621 |

Riesgo potencial en procesamiento HTTP, sesiones, caché y correo. El inventario afectado no demuestra exposición de cada ruta. Se requiere evaluar aplicabilidad y resolución de las dependencias antes de aprobar la validación. No se cambió ningún paquete.

### M-01 · MEDIO · PostgreSQL sin validar · No bloquea por sí solo el ensayo sintético

`Get-Command initdb,pg_ctl,postgres,psql` no encontró herramientas locales; `docker image ls postgres` no pudo conectar con el motor Docker. PDO `pgsql` por sí solo no proporciona un servidor desechable. No se utilizó la instancia persistente ni se crearon roles. Los 17 casos omitidos por sus condiciones originales requieren PostgreSQL desechable. SQLite no acredita bloqueos de cuenta/vínculo, `FOR UPDATE`, concurrencia ni privilegios sobre las nuevas tablas y secuencias. Revisar `ExamDraftService.php:44–52` y los scripts de privilegios antes de integrar PostgreSQL.

### M-02 · MEDIO · Cobertura web separada · No bloquea por sí sola

`tests/Frontend/Exams/Drafts.test.js:25–29,102–113` simula transporte y respuestas; `DraftContractTest.php` comprueba el servidor por separado. La compilación y estas pruebas no prueban un viaje completo navegador–Laravel con cookies, CSRF y recarga real. `DraftContext.php` deniega el contexto sin pares autorizados; los pares sintéticos solo se inyectan en pruebas. No se habilitó acceso real.

### B-01 · BAJO · Descubrimiento de Vitest limitado · No bloquea

`vite.config.js` limita la ejecución general a `tests/Frontend/Exams/**/*.test.js`. Hoy abarca el inventario encontrado, pero otros directorios o extensiones futuros quedarían fuera.

## Cambios de esta revisión

- Creado `docs/validacion-integral-exm-01a.md`.
- Creado `tests/Feature/Exams/DraftItemIdentityTest.php`, regresión prevista por T022. No se modificaron las pruebas existentes ni la implementación.
- Retirados el contador temporal de Vitest y las sondas temporales de PHPUnit. Los XML y la compilación se generaron fuera del repositorio.
- `tasks.md` sin cambios: **T022 pendiente por A-01 y A-02; T023 pendiente y sin ejecutar**. No se modificaron Constitución, configuración de entorno, secretos ni infraestructura. Sin operaciones de escritura en Git.

## Revalidación posterior

- **A-01:** `app/Modules/Exams/DraftItems.php` devuelve el mismo ID entero con el que comprobó la pertenencia al borrador. Se conserva la regresión HTTP y se añaden dos casos en `tests/Unit/Exams/DraftItemsTest.php`: normalización de `+12` y rechazo de `12` y `+12` en el mismo envío.
- **A-02:** la simulación de Composer acotó la operación a los seis paquetes Symfony afectados. Se actualizó `composer.lock` de 8.2.0 a 8.2.2 sin cambiar restricciones de `composer.json`.
- **B-01:** `vite.config.js` descubre `*.test.*` y `*.spec.*` en todo `tests/` para JS, JSX, TS y TSX. `npm run test:exams` conserva su filtro específico. La ejecución general `npx --no-install vitest run` descubrió el mismo archivo de cinco casos y todos pasaron. Vite compiló en un directorio temporal y `npm audit` informó cero vulnerabilidades.

### Resultado de la segunda ejecución

Se ejecutó `composer update symfony/error-handler symfony/http-foundation symfony/http-kernel symfony/mailer symfony/mime symfony/routing --no-scripts --no-interaction --no-progress` tras la simulación `--dry-run`. Composer confirmó seis actualizaciones, sin altas ni bajas. `composer audit --format=json` y `composer audit --locked --format=json`: cero avisos. `composer validate --no-check-publish` y `php vendor/bin/pint --test` satisfactorios.

| Comando | Resultado |
|---|---|
| `php vendor/bin/phpunit --do-not-cache-result tests/Unit/Exams tests/Feature/Exams` | 40/40, 480 aserciones. Incluye aislamiento, contrato, persistencia, autorización y la regresión HTTP de A-01. |
| `php vendor/bin/phpunit --do-not-cache-result --display-skipped` | 89 descubiertas, 72 satisfactorias, 17 omitidas por prerrequisitos PostgreSQL, 731 aserciones, cero fallos. |
| `npm run test:exams` y `npx --no-install vitest run` | 5/5 en cada ejecución, sin duplicarlas en el total. |
| `npm run build -- --outDir <directorio temporal>` | Compilación satisfactoria con la configuración final. |

**EXM-01A: 45/45 pruebas satisfactorias** (40 PHPUnit + 5 Vitest). Suite general combinada: 94 descubiertas, 77 satisfactorias, 17 omitidas y cero fallos. Las aserciones de la segunda ejecución son las informadas por PHPUnit; el contador temporal de Vitest solo se utilizó en la primera.

**A-01, A-02 y B-01 resueltos.** T022 completada con las observaciones M-01 y M-02 abiertas: faltan PostgreSQL desechable y la prueba de extremo a extremo en navegador. Se mantuvo SQLite en memoria y no se utilizó PostgreSQL persistente. T023 sigue pendiente y GOV-01 abierto. Este resultado no constituye el cierre de EXM-01A.
