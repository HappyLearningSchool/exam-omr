# Tasks: EXM-01A · Borradores propios de exámenes

**Input**: [plan aprobado](plan.md), [spec](spec.md), [research](research.md), [modelo](data-model.md), [contrato](contracts/exam-drafts.md) y [validación](quickstart.md).

**Prerequisites**: revisar consistencia antes de programar. GOV-01 sigue abierto; solo aislamiento sintético según [plan del MVP §1](../../docs/plan-implementacion-mvp.md).

**Tests**: unitarias, funcionales, contrato e interacción solicitadas. **Organization**: US1 identifica solo el tramo EXM-01A de P1 «Docente autor prepara un examen reutilizable». A1–A5 remiten al plan. Rutas desde la raíz. `[P]` indica paralelismo dentro del grupo indicado.

## Phase 1: Setup

**Objetivo:** preparar las herramientas sin acceso a servicios ni datos reales.

- [X] T001 [P] Incorporar descubrimiento de Unit junto a Feature en `phpunit.xml` y verificar los valores forzados SQLite en memoria y URL vacía.
- [X] T002 [P] Resolver el adaptador PHP de Inertia compatible con Laravel 13 en `composer.json` y `composer.lock`, sin scripts de inicialización de datos.
- [X] T003 [P] Configurar Vue 3, Inertia Vue, plugin Vue de Vite, Vitest, Vue Test Utils, entorno DOM y script `test:exams` para `tests/Frontend/Exams/` en `package.json`, `package-lock.json` y `vite.config.js`.

## Phase 2: Foundational

**Objetivo:** aislar las pruebas antes de cualquier escritura y disponer de una entrada web mínima.

- [X] T004 [P] Preparar `tests/Support/IsolatedExamTestCase.php` con comprobación previa a `RefreshDatabase` de entorno testing, SQLite `:memory:`, URL vacía, ausencia de caché de configuración y de `OMR_PG_AUDIT_URL`. Abortar si falla, impedir HTTP externo y usar sesión y clave efímeras.
- [X] T005 [P] Montar Inertia en `resources/js/app.js` y `resources/views/app.blade.php`, resolver `Pages/Exams` y registrar `app/Http/Middleware/HandleInertiaRequests.php` en `bootstrap/app.php` conservando login y rutas existentes.
- [X] T006 [P] Definir el límite local de contexto docente en `app/Modules/Exams/DraftContext.php` según `data-model.md` (`Context.actor`, `Context.institution`, `Context.link`, `Context.pairs`); denegar sin contexto autorizado, sin consultar Cuaderno.
- [X] T007 Preparar `tests/Support/ExamFixtures.php` sobre T004 y T006: enlaces y usuarios sintéticos válidos, revocados y de otra institución, pares simulados exclusivos de pruebas y banco vacío sin registros ficticios de banco. Verificar que el aislamiento falla de forma segura con configuración simulada inválida en `tests/Unit/Exams/IsolationTest.php`.

**Checkpoint:** no ejecutar pruebas de escritura si el control de T004 falla. El doble académico no reemplaza la política de propiedad.

## Phase 3: User Story 1 — Borrador de examen propio (P1)

**Goal:** crear, editar, ordenar y recuperar preguntas que solo pertenecen al examen.

**Independent Test:** abrir lista vacía con un docente sintético, guardar un borrador, añadir dos preguntas, invertirlas, guardar y reabrir. Verificar contenido, orden, cero llamadas externas y ausencia de escrituras en banco; denegar a un segundo docente.

### Tests for User Story 1

- [X] T008 [P] [US1] Escribir pruebas unitarias de estructura, numeración, identidad y rechazo de duplicados y omisiones en `tests/Unit/Exams/DraftItemsTest.php` (A2–A3).
- [X] T009 [P] [US1] Cubrir las cinco rutas del contrato con `assertInertia`, redirecciones, props y errores en `tests/Feature/Exams/DraftContractTest.php` (A1, A3, A5).
- [X] T010 [P] [US1] Probar creación sin ítems, edición de cabecera, dos preguntas, reordenación, recarga, actualización repetida y reversión tras fallo inducido en `tests/Feature/Exams/DraftPersistenceTest.php`; comprobar ausencia de consultas a banco y tráfico HTTP externo (A1–A3).
- [X] T011 [P] [US1] Probar visitante, revocación, vínculo ausente, institución distinta, listado filtrado, lectura y modificación ajenas, manipulación de propietario e ítem de otro borrador en `tests/Feature/Exams/DraftAccessTest.php` (A3–A4).
- [X] T012 [P] [US1] Escribir pruebas Vue de lista vacía, edición, movimiento, envío, preservación de errores y confirmación tras éxito en `tests/Frontend/Exams/Drafts.test.js` con props del contrato y sin controles de banco o emisión (A1–A2, A5).

### Implementation for User Story 1

- [X] T013 [US1] Diseñar la migración aditiva `database/migrations/2026_12_15_000001_create_exam_drafts.php` según `data-model.md` (`Draft.id`, `Draft.owner`, `Draft.institution`, `Draft.createdAt`, `Draft.updatedAt`, `Item.id`, `Item.draft`, `Item.position`); documentar integridad y recuperación en `specs/001-gestion-examenes-omr/data-model.md` antes de aplicarla solo en memoria.
- [X] T014 [US1] Modelar relaciones y conversiones de cabecera e ítems en `app/Modules/Exams/ExamDraft.php` y `app/Modules/Exams/DraftItem.php` conforme a `data-model.md` (`Draft.items`, `Item.draft`, `Item.position`) sin dependencia del banco.
- [X] T015 [P] [US1] Implementar política para listar, crear, leer y editar en `app/Modules/Exams/DraftPolicy.php` según `data-model.md` (`Context.actor`, `Context.institution`, `Context.link`, `Draft.owner`, `Draft.institution`), verificando permisos y ámbito concretos.
- [X] T016 [P] [US1] Validar campos permitidos y errores por índice en `app/Http/Requests/SaveExamDraftRequest.php` según `data-model.md` (`Draft.course`, `Draft.subject`, `Draft.instructions`, `Draft.date`, `Draft.duration`, `Draft.items`, `Item.id`, `Item.prompt`, `Item.type`, `Item.difficulty`, `Item.explanation`, `Item.options`, `Item.criteria`, `Item.answer`, `Item.suggestedPoints`, `Item.points`, `Item.settings`), solo estructura.
- [X] T017 [P] [US1] Resolver identidad y orden en `app/Modules/Exams/DraftItems.php` conforme a `data-model.md` (`Draft.items`, `Item.id`, `Item.draft`, `Item.position`) y cubrir reordenación sin pérdida de ítems.
- [X] T018 [US1] Implementar consultas acotadas y guardado transaccional en `app/Modules/Exams/ExamDraftService.php` con T015–T017, revalidación del par de `data-model.md` (`Context.pairs`, `Draft.course`, `Draft.subject`), coordinación con revocaciones, orden sin colisiones, auditoría mínima y reversión completa.
- [X] T019 [US1] Conectar acciones de `app/Http/Controllers/ExamDraftController.php` en `routes/web.php` con sesión, CSRF, acceso institucional y política por operación; aplicar `specs/001-gestion-examenes-omr/contracts/exam-drafts.md` y sus respuestas de error.
- [X] T020 [P] [US1] Construir lista propia y navegación de creación y edición en `resources/js/Pages/Exams/Index.vue` con estado vacío.
- [X] T021 [P] [US1] Construir formulario de cabecera, alta y edición directa de ítems, reordenación, revisión, errores y confirmación en `resources/js/Pages/Exams/Edit.vue` con el contrato de T019.

**Checkpoint:** comprobar US1 sin padrón, banco poblado, documentos ni permisos reales. Una edición fallida no deja escrituras parciales.

## Phase 4: Polish & Cross-Cutting Concerns

- [X] T022 Ejecutar la guía `specs/001-gestion-examenes-omr/quickstart.md` en el entorno aislado, verificar descubrimiento y resultados de ambas suites PHP, contrato, interacción Vue, compilación y Pint; añadir regresiones para defectos reproducibles en `tests/Feature/Exams/` o `tests/Unit/Exams/`.
- [X] T023 Contrastar A1–A5 de `specs/001-gestion-examenes-omr/plan.md` con cambios y pruebas reales, registrar evidencia y límites en `specs/001-gestion-examenes-omr/quickstart.md` y verificar el principio X sin declarar aceptación operativa. [Matriz y dictamen](../../docs/trazabilidad-exm-01a.md).

## Dependencies & Execution Order

Preparación T001–T003 → fundamentos T004–T006 → T007 → US1: pruebas T008–T012 → T013 → T014 → T015–T017 → T018 → T019 → T020–T021 → T022 → T023. Cada grupo paralelo espera a sus predecesores. Verificar primero que las pruebas detectan la ausencia del comportamiento previsto.

## Parallel Example: User Story 1

Tras T007, el contrato HTTP (T009), la persistencia (T010), los accesos (T011), la interacción Vue (T012) y el orden (T008) usan archivos distintos. Tras T019, lista y editor pueden avanzar en paralelo.

## Implementation Strategy

Entregar únicamente US1: primero recuperar el borrador propio, después conservar las preguntas y su orden, finalmente comprobar aislamiento y comportamiento web. Detenerse al verificar A1–A5. No adelantar EXM-01B/C/D, Cuaderno real, emisión, OMR ni calificaciones.
