# EXM-01A · Revisión final de trazabilidad (T023)

**16/12/2026 · `feature/exm-01a-drafts` · Dictamen: aprobado con observaciones para el incremento sintético aislado.**

La revisión requerida por el [principio X](../.specify/memory/constitution.md#x-desarrollo-guiado-por-especificaciones) queda realizada. Se puede cerrar el trabajo técnico planificado para el borrador aislado. **No se acredita el funcionamiento en PostgreSQL ni el recorrido completo en navegador.** GOV-01 sigue abierto. El dictamen no autoriza integración real, piloto ni producción.

## Base de la revisión

Se contrastó el árbol de trabajo, incluidos los archivos no rastreados, con los siguientes documentos:

- [Especificación](../specs/001-gestion-examenes-omr/spec.md): P1 «Docente autor prepara un examen reutilizable» (línea 23), BP-01 y BP-10 (226 y 235), EVX-01 (249), requisitos funcionales (337–366) y no funcionales (385–388). DA-01 procede de [decisiones-pendientes.md](../specs/001-gestion-examenes-omr/decisiones-pendientes.md), línea 13.
- [Plan aprobado](../specs/001-gestion-examenes-omr/plan.md), líneas 19–27; [tareas](../specs/001-gestion-examenes-omr/tasks.md); [modelo](../specs/001-gestion-examenes-omr/data-model.md); [contrato web](../specs/001-gestion-examenes-omr/contracts/exam-drafts.md); [guía](../specs/001-gestion-examenes-omr/quickstart.md) y [secuencia del MVP](plan-implementacion-mvp.md).
- Resultados de la [segunda ejecución de T022](validacion-integral-exm-01a.md#resultado-de-la-segunda-ejecución), no del dictamen inicial. T023 inspeccionó código y aserciones existentes; no repitió T022. Los resultados corresponden al árbol local sin un commit de referencia.

**Evidencia disponible:** 40 pruebas PHP de exámenes con 480 aserciones y 5 pruebas Vue satisfactorias. En la suite general, que ya incluye las anteriores, 77 satisfactorias, 0 fallidas y 17 omitidas de 94. Composer y npm sin avisos en la revalidación. No se suman las sondas temporales de QA ni se atribuye al segundo pase el recuento de aserciones Vue del primero.

## Matriz de trazabilidad

Todas las filas corresponden a US1, el tramo de borrador de P1. **Verificado** se limita al comportamiento y entorno de esa fila; no equivale a completar el FR global. **Parcial** indica qué parte no demuestra la evidencia. Las referencias tras `:` son líneas de inicio en el árbol revisado.

| Requisito | Escenario | Criterio observable | Tareas | Responsable | Prueba | Estado y evidencia |
|---|---|---|---|---|---|---|
| FR-007, FR-030, DA-01 | A1 · empezar sin banco | Lista vacía, elegir par permitido, guardar sin ítems y localizar el propio | T005–T007, T009, T013–T015, T018–T021 | `DraftContext`, `DraftPolicy`, `ExamDraftService::listing/editor/save`, `Index.vue`, `Edit.vue` | C:25,34; P:49; V:52,58,64 | **Verificado en aislamiento.** Se comprueban lista, par, redirección, `items=[]`, ID y reapertura por HTTP. El par proviene de fixtures. |
| RNF-001/002, AI-02 | A1 · independencia de servicios | Sin petición académica ni base persistente en los ensayos de borrador | T001, T004, T006–T007, T010 | `IsolatedExamTestCase`, `ExamFixtures`, `DraftContext` | I:32,43; P:49,91 | **Verificado.** Rechazo de configuraciones inseguras, SQLite en memoria, `Http::assertNothingSent()`. No acredita el conector académico real. |
| FR-004, FR-007, EVX-01 | A2 · añadir dos preguntas propias | Recuperar enunciado, tipo, opciones, criterios, clave, dificultad, puntos, configuración y explicación según contenido enviado | T010, T012–T014, T016, T018, T021 | `SaveExamDraftRequest`, `DraftItem::form`, `ExamDraft::form`, `Edit.vue` | P:49, especialmente 60–69; V:64 | **Verificado para los ejemplos.** Compara cada campo enviado tras guardar selección única y respuesta corta. No hay evidencia de todas las combinaciones de tipos ni de adjuntos. |
| FR-007, EVX-01 | A2 · corregir y reordenar | Conservar identidad, nuevo texto y orden tras invertir y reenviar sin duplicar el examen | T008, T010, T012, T014, T017–T018, T021 | `DraftItems::normalize`, `ExamDraft::items`, `ExamDraftService::save`, `Edit.vue::move` | U:19,35,55; P:69–85; R:13; V:82 | **Verificado.** IDs invertidos y estables, cabecera y textos recuperados; el ID con signo ya no provoca 500. No se infiere idempotencia de un POST repetido. |
| FR-030, BP-01, BP-10 | A2 · guardar solo en examen | No exigir banco ni generar altas, búsquedas o emisión | T010, T012–T014, T018, T020–T021 | Migración de borradores, `ExamDraftService`, ambas páginas | P:52–88; V:34–44,64 | **Verificado solo el camino sin banco.** Registro SQL del flujo, controles y carga enviada; no hay modelo ni llamada de banco en este módulo. La acción optativa es posterior. |
| EVX-01, RNF-001 | A3 · entradas inválidas | Rechazar par no concedido, lista inválida, identificador ajeno, duplicado u omitido y errores de campo | T008–T011, T015–T019 | `DraftPolicy::authorizePair`, `SaveExamDraftRequest`, `DraftItems`, `ExamDraftService` | C:55,66; U:55; A:89,100; R:13 | **Verificado para los casos probados.** 403 para par no autorizado; errores por índice y formularios previos intactos. Duplicados y omisiones probados en dominio. |
| EVX-01, principio III | A3 · fallo durante escritura | Revertir cabecera, ítems y auditoría, sin éxito ficticio | T010, T013–T014, T018–T019 | `ExamDraftService::save`, `ExamDraftController::save` | P:91; sonda tardía documentada en T022 | **Verificado en SQLite.** Se compara el formulario previo y posterior; la sonda tras insertar el evento conservó solo el evento inicial. No hay prueba permanente del fallo tardío. |
| FR-029, AI-01/03, RNF-001 | A4 · sesión y vigencia | Redirigir visitante; denegar cuenta o enlace revocado, ausencia de vínculo u otra institución | T006–T007, T011, T015–T016, T018–T019 | `auth`, `RequireInstitutionalAccess`, `DraftContext::forTeacher`, `DraftPolicy` | I:43; A:38,55,63; sondas T022 | **Verificado en contexto sintético.** Incluye revocación durante una sesión. Se reutiliza el acceso institucional; no se certifica el ciclo de alta o custodia. |
| FR-007, DA-01, RNF-001 | A4 · segundo profesor | Ocultar del listado y denegar GET/PUT ajenos como inexistentes. Impedir apropiación por formulario | T011, T015–T019 | `DraftPolicy::owned`, `SaveExamDraftRequest::authorize/after`, `ExamDraftService` | A:72,89,100 | **Verificado.** Primero se abre como propietario; después se compara con un ID ausente, ambos 404 para el tercero. El propietario conserva el original. |
| EVX-01, RNF-002/004 | A5 · error, corrección y confirmación | Error por campo, conservar datos locales, confirmar solo al recibir éxito, recuperar edición | T002–T005, T009–T010, T012, T016, T019–T021 | `HandleInertiaRequests`, `ExamDraftController`, `Edit.vue::save`, `Index.vue` | C:34,66; P:49; V:95 | **Parcial de extremo a extremo.** Laravel verifica props, sesión, errores y redirecciones; Vue verifica cambios ante callbacks simulados. Ninguna prueba recorre ambos en una sesión de navegador (M-02). |

**Localización de pruebas**:

- U: [DraftItemsTest](../tests/Unit/Exams/DraftItemsTest.php); I: [IsolationTest](../tests/Unit/Exams/IsolationTest.php).
- C: [DraftContractTest](../tests/Feature/Exams/DraftContractTest.php); P: [DraftPersistenceTest](../tests/Feature/Exams/DraftPersistenceTest.php); A: [DraftAccessTest](../tests/Feature/Exams/DraftAccessTest.php); R: [DraftItemIdentityTest](../tests/Feature/Exams/DraftItemIdentityTest.php).
- V: [Drafts.test.js](../tests/Frontend/Exams/Drafts.test.js). Sus líneas 25–29 sustituyen el transporte; 102 y 113 invocan respuestas simuladas. El test de persistencia valida campos en la primera lectura y, tras reordenar, cabecera, IDs y textos; no repite la comparación de cada campo opcional.

## Arquitectura y modelo observados

- **Laravel:** [rutas](../routes/web.php) 14–21 y [controlador](../app/Http/Controllers/ExamDraftController.php) 19–42. El [request](../app/Http/Requests/SaveExamDraftRequest.php) comprueba acceso antes de validar escrituras. [DraftContext](../app/Modules/Exams/DraftContext.php) vuelve a leer usuario, institución y vínculo. [DraftPolicy](../app/Modules/Exams/DraftPolicy.php) restringe por actor, institución y pares; listado y edición usan ese alcance. Crear y editar requieren además un par permitido. No se delega la decisión a Vue.
- **Persistencia:** [servicio](../app/Modules/Exams/ExamDraftService.php) 41–89. Revalida dentro de la transacción, asocia dueño e institución desde servidor, bloquea el borrador al editar, verifica IDs antes de guardar y desplaza temporalmente posiciones para evitar colisiones. En PostgreSQL prevé bloqueo de cuenta y vínculo; esa rama no se ejercitó. [DraftItems](../app/Modules/Exams/DraftItems.php) normaliza el ID verificado y deriva posiciones desde 1. La auditoría no copia enunciados ni claves.
- **Presentación:** `resources/js/app.js` resuelve las páginas de Inertia. [Index.vue](../resources/js/Pages/Exams/Index.vue) enlaza creación y edición. [Edit.vue](../resources/js/Pages/Exams/Edit.vue) filtra asignaturas, captura y mueve preguntas, permite revisar y envía `useForm`. Adopta los IDs del servidor al guardar. No calcula notas ni concede permisos.

| Diseño | Implementación en la [migración](../database/migrations/2026_12_15_000001_create_exam_drafts.php) y modelos | Correspondencia y evidencia |
|---|---|---|
| Contexto autorizado | Usuario, institución y `TeacherLink` existentes; pares en memoria por vínculo | No se crea catálogo. [ExamFixtures](../tests/Support/ExamFixtures.php) es el proveedor sintético. Sin pares, se deniega por diseño. I:43. |
| `Draft` | `exam_drafts`: ID, `owner_id`, `institution_id`, curso, asignatura, instrucciones, fecha, duración y timestamps. Índice institución/propietario/actualización. [ExamDraft](../app/Modules/Exams/ExamDraft.php) define ambos `belongsTo`, `hasMany` ordenado y proyecciones. | Coincide. El estado borrador lo expresa la tabla, sin transición de emisión. El formulario no expone `owner_id` ni `institution_id`. C:34, P:49, A:89. |
| `Item` | `draft_items`: FK obligatoria al padre, ID, posición y `content` JSON. Único por `(draft_id, position)`. [DraftItem](../app/Modules/Exams/DraftItem.php) convierte JSON y restituye `settings` como objeto. | Coincide. Consecutividad y forma se exigen en Laravel; la BD garantiza unicidad, no secuencia sin huecos. U:19, P:49 y sonda de esquema T022. |
| Evento mínimo | `exam_draft_events`: borrador, actor, `created`/`updated`, fecha. Las cinco FK del conjunto restringen borrado; `down()` comprueba que no existan filas. | Coincide. T022 verificó las FK, el índice y la restricción única en memoria. `down()` solo se revisó estáticamente. No hay contenido versionado ni restauración de revisiones. |

## Contrato web y diferencias

Prefijo `/exams/drafts`, sesión web, `auth` y acceso institucional. Las rutas con `{draft}` requieren dígitos. La protección CSRF proviene del grupo web; su ejercicio en navegador queda pendiente.

| Método y sufijo | Implementación y respuesta | Evidencia |
|---|---|---|
| `GET` raíz | `index` → `Exams/Index`, `drafts[]` con `id`, `course`, `subject`, `updatedAt` | C:25,34; A:72 |
| `GET /create` | `edit` sin ID → `Exams/Edit`, `draft=null`, `contexts[]` con pares y etiquetas | C:25 comprueba el par; V:64 consume etiquetas de prueba |
| `POST` raíz | `save` sin ID → creación y 303 a `/{id}/edit` | C:34 y R:13 |
| `GET /{draft}/edit` | `edit` con ID → `Exams/Edit`, formulario ordenado y contextos del actor | C:34, P:49, A:72 |
| `PUT /{draft}` | `save` con ID → actualización transaccional y 303 a edición | C:34, P:49,91, A:72,100 |

`course` y `subject` son textos obligatorios; `items` debe estar presente y puede ser `[]`. `instructions`, `date` y `duration` son opcionales. Solo los ítems existentes llevan `id`; `prompt` y `type` son obligatorios. El request limita claves de cabecera e ítem y comprueba listas, textos y números. La validación web devuelve errores de sesión por campo. En fallos de persistencia capturados se vuelve con error genérico `draft`; la prueba P:91 permite también un error de servidor sin detalle. No se demuestra el formato de todos los fallos posibles.

**Precisiones y cobertura incompleta:**

1. El contrato no especifica el máximo de 255 caracteres de las referencias, `Y-m-d` para fecha ni que la lista `answer` sea de textos. Son restricciones de `SaveExamDraftRequest` compatibles con el formulario actual, pero más concretas que la descripción. No hay pruebas individuales para todas las variantes ni para cada campo prohibido. La clave `settings` admite propiedades no tipadas; no se acredita un esquema cerrado.
2. `contexts` entrega `courseLabel` y `subjectLabel`; si faltan se usa la referencia. Las pruebas HTTP no exigen esas etiquetas y Vue las recibe de datos preparados. La revisión de orden tiene código, pero el botón de revisión no se prueba directamente. No hay evidencia para declarar la interfaz completa verificada en navegador.
3. El plan dice que contrato e interfaz se prueban juntos. La evidencia actual enlaza pruebas independientes mediante la misma forma de datos; no hay ejecución integrada de ambos. Es la limitación M-02, no una discrepancia demostrada de rutas. No se encontró contradicción bloqueante entre las cinco rutas y el contrato del tramo aislado.

## Límite de aceptación

| Ámbito de P1 | Lo demostrado en A | Lo que queda pendiente |
|---|---|---|
| EXM-01B / BNK-02 | Captura básica de tipo, dificultad, puntos, clave o criterios. FR-003, FR-005 y FR-006 solo tienen aspectos parciales de presentación o captura. | Reglas completas por tipo, validación de claves y rúbricas, máximos y distribución. No se certifican todos los tipos por mostrar cinco opciones. |
| EXM-01C / BNK-01 | El ítem pertenece al examen sin banco previo ni guardado automático. La revisión de dependencias y el SQL del flujo probado concuerdan. | FR-001, parte optativa de FR-030 y BP-10, clasificación del banco, búsqueda, filtros, reutilización, confirmación e idempotencia de altas. Tampoco se aceptan adjuntos de FR-004. |
| EXM-01D / BNK-04 | Contenido mutable con ID estable y evento mínimo. | FR-009 y requisitos de instantáneas, revisiones, retirada e historial. Los eventos no permiten reconstruir una versión anterior. |

No se observó adelanto de estos módulos en las rutas, clases, tablas ni páginas de borradores. El alcance tampoco incluye FR-008 (aplicación por secciones), consulta real FR-028, emisión, QR, OMR ni calificaciones. P1, EVX-01, FR-004, FR-007, FR-029 y FR-030 **no se declaran completos en todo el MVP**. EXM-01 requiere A–D.

## Observaciones abiertas y decisión

| Observación | ¿Impide cerrar T023 o el trabajo técnico aislado? | Evidencia exigible antes de ampliar la aceptación |
|---|---|---|
| M-01 · PostgreSQL desechable | No. El plan acepta SQLite en memoria en A. Las 17 omisiones no cuentan como éxitos. | Antes de afirmar compatibilidad PostgreSQL: esquema y privilegios efectivos de tablas/secuencias, bloqueos, revocación concurrente, integridad y reversión en instancia desechable. Los casos heredados omitidos no bastan por sí solos para probar los borradores. |
| M-02 · navegador real | No para esta revisión ni para la aceptación por componentes. **Sí impide afirmar que A5 está verificado de extremo a extremo**. | Antes de aceptar el flujo web real: sesión, CSRF, Vite/Inertia, selección, error recuperable, reordenación, guardado, recarga y denegación al segundo profesor en navegador con contexto de ensayo autorizado. |

Se completa T023 porque la correspondencia, los límites y la evidencia quedaron registrados. La aprobación con observaciones se limita al incremento sintético. Las condiciones operativas de GOV-01 siguen vigentes en sus respectivos hitos.
