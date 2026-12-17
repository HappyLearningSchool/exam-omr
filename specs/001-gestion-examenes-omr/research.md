# Fase 0 · Decisiones técnicas de EXM-01A

La comprobación inicial de la [Constitución](../../.specify/memory/constitution.md) permite diseñar el borrador dentro de Laravel, sin excepciones. Las siguientes decisiones concretan el diseño, no políticas institucionales.

| Decisión | Motivo y evidencia local | Alternativa descartada |
|---|---|---|
| Agregado mutable de cabecera e ítems ordenados, transacción única | FR-004, FR-007, FR-030 y EVX-01 permiten editar sin banco. [Arquitectura](architecture.md): ítem de borrador distinto del emitido. | Crear una pregunta de banco o una instantánea por cada edición adelantaría C/D. |
| Contexto de cursos y asignaturas autorizado por servidor, simulado exclusivamente en pruebas | D-01 y D-03. Se puede sustituir la consulta en el límite del módulo sin sustituir la autorización del borrador. | Consultar Cuaderno o confiar en un identificador arbitrario del navegador. |
| Sesión Laravel, acceso institucional, vínculo docente local vigente y política por operación, propietario e institución | `routes/web.php`, `app/Models/User.php` y `app/Modules/InstitutionalAccess/`. La cuenta activa por sí sola no acredita docencia. Revalidar al escribir y coordinar con `AccountAccessLock` en PostgreSQL. | Bypass de permisos para pruebas o autorización solo en Vue. |
| Página Inertia y Vue 3 sobre Vite existente, conservando login Blade | `composer.json` y `package.json` incluyen Laravel 13 y Vite 7, no los adaptadores. Prever `inertiajs/inertia-laravel`, `@inertiajs/vue3`, `vue` y `@vitejs/plugin-vue` compatibles, con archivos de bloqueo revisados. | SPA con API adicional o editor en Blade: duplicaría contratos o incumpliría RNF-002. |
| PHPUnit para dominio y contrato Inertia; Vitest, Vue Test Utils y DOM simulado para editor | `phpunit.xml` solo descubre Feature. Incorporar Unit y ejecutar suites por ruta. No existe aún suite Vue. | Solo compilar recursos no comprueba la interacción. |
| SQLite en memoria como destino exclusivo del ensayo inicial | `phpunit.xml` fuerza SQLite, `:memory:` y URL vacía. `tests/Feature/AcademicIntegrationTest.php` admite un destino alternativo vía `OMR_PG_AUDIT_URL`: no heredar esa ruta en EXM-01A. | Base local persistente. La concurrencia y los privilegios de PostgreSQL requieren después un ensayo desechable independiente. |

No quedan incógnitas técnicas que exijan elegir una regla académica para A. Versiones exactas de paquetes y compatibilidad se verifican al preparar el incremento. GOV-01 y los ensayos de integración conservan sus propios criterios.
