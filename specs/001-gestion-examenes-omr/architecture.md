# Arquitectura de exam-omr

**Estado** — Segunda revisión aceptada por el propietario como propuesta arquitectónica.

La [especificación](spec.md) conserva la autoridad sobre los requisitos y fue aprobada institucionalmente como especificación completa (GOV-01, 2026-12-15; ver `docs/gov-01-aprobacion-institucional.md`). Esta aprobación no resuelve individualmente D-01 a D-10 ni A-06. Este documento desarrolla la dirección técnica bajo la [Constitución v1.0.0](../../.specify/memory/constitution.md). Las políticas institucionales se gestionan en el [registro de decisiones](decisiones-pendientes.md) y la [revisión institucional](revision-aprobacion-institucional.md).

**Actualización 2026-12-15.** DP-09 acota el alcance inicial al banco privado por profesor. Las preguntas pueden nacer dentro del examen y guardarse solo con consentimiento individual. La compartición institucional queda fuera del alcance inicial y su discrepancia con DP-05 se registra como A-06.

## Estado de las decisiones

| Categoría | Alcance |
|---|---|
| **Producto aprobado por el propietario** | MVP exclusivamente en línea, recuperación segura de envíos iniciados en línea, Cuaderno de Notas como fuente académica de solo lectura mediante Laravel, transcripción manual de notas, presentación fija por emisión y publicación interna por el docente responsable. Rigen DP-01 a DP-07. |
| **Dirección arquitectónica aceptada** | Monolito modular Laravel, Vue 3 con Inertia.js, Android con Flutter, PostgreSQL, Redis y trabajadores, almacenamiento privado y servicio OMR con Python, FastAPI y OpenCV. Modelo separado de versión, emisión, participación y evidencia. Aplicación por oferta como propuesta de estructura multisección. |
| **Pendiente institucional** | Equivalencia entre ofertas, tratamiento de traslados y doble aparición, unidad de confirmación y publicación, facultades excepcionales, delegaciones, custodia, escala y reglas académicas. |
| **Pendiente de verificar** | Contrato, permisos, matrículas activas e identificadores de Cuaderno de Notas, contingencia, capacidad y recuperación del entorno, formatos y perfiles OMR, protección y caducidad de capturas temporales. |

## Arquitectura general

```mermaid
flowchart LR
    WEB["Vue 3 e Inertia.js"] --> L["Laravel: web y API REST"]
    MOV["Flutter Android en línea"] --> L
    L -->|Solo lectura| C["Cuaderno de Notas"]
    L --> PG["PostgreSQL: estado, auditoría y outbox"]
    L --> S["Almacenamiento privado"]
    PG --> P["Publicador y reconciliador Laravel"]
    P --> R["Redis"]
    R --> W["Trabajador Laravel"]
    W -->|Intento y acceso acotado| O["Python, FastAPI y OpenCV"]
    S -->|Lectura temporal autorizada| O
    O -->|Observaciones y diagnóstico| W
    W --> PG
    W --> S
```

Laravel autoriza, valida evidencia, persiste, calcula, confirma, publica, corrige y audita. Python reconoce y devuelve observaciones. El servicio OMR carece de acceso directo a PostgreSQL y de autoridad académica. Redis transporta trabajo recuperable. PostgreSQL conserva el estado duradero y el despacho pendiente.

## Modelo conceptual

| Concepto | Identidad, relación e historial |
|---|---|
| Institución, usuario, roles y concesiones | La institución delimita el ámbito. El usuario tiene identidad local. Los permisos se conceden por operación y recurso, con vigencia y responsable. Vincular la cuenta con el docente externo requiere una verificación autorizada. |
| Contexto académico externo | Cuaderno de Notas conserva estudiantes, docentes, matrículas, asignaciones, años, cursos, asignaturas, secciones y ofertas. Laravel conserva referencias verificadas y contexto histórico. La matrícula visible es auxiliar. |
| Banco privado, preguntas y rúbricas | Cada profesor posee su banco. Una pregunta puede nacer como ítem del examen y convertirse en pregunta guardada solo cuando se activa «Guardar en mi banco». Las preguntas guardadas y sus rúbricas tienen revisiones inmutables y autoría. La búsqueda y los filtros son privados. No hay banco institucional ni colecciones compartidas en el alcance inicial. Al incorporar, el examen conserva una instantánea de contenido, recursos y reglas, con independencia de que la fuente se haya guardado o no. |
| Examen | Instrumento reutilizable con identidad propia, asignatura, curso y responsable. |
| Versión de examen e ítem emitido | Congelan contenido, opciones, orden, puntos, claves, recursos y rúbricas. Fijan la plantilla y el mapa de ítems y regiones. Una versión puede servir a varias convocatorias elegibles. |
| Evaluación agrupadora | Convocatoria que usa una versión común y agrupa aplicaciones de secciones elegibles del mismo curso. |
| Aplicación por sección | Vincula convocatoria, sección, año, `course_offering_id` y padrón histórico. Una oferta identifica una materia impartida en una sección concreta. |
| Participación agrupadora | Identidad del estudiante externo verificado dentro de la convocatoria. Permite detectar una doble aparición entre ofertas. |
| Participante de sección | Pertenencia observada a una aplicación, con matrícula, procedencia y contexto histórico. Varias pertenencias pueden reflejar historial o un conflicto pendiente. |
| Emisión | Acto auditable con identidad propia que pone en circulación documentos de una versión para una aplicación y participantes identificados. Puede cubrir solo parte del padrón. |
| Hoja y página lógica | La hoja tiene identidad y QR opaco propios. Se vincula al participante de sección y a la emisión. La página lógica representa una página esperada de esa hoja. |
| Lote, recepción y original | El lote agrupa recepciones. Cada recepción registra una operación confirmada. Puede referenciar un original ya recibido en otro lote autorizado. El original y su huella permanecen inmutables. |
| Página física, intento, evidencia y lectura | La página física conserva su índice en el original. El intento fija configuración y motor de reconocimiento. La evidencia conserva su procedencia. La lectura es una observación por página y región. La atribución a página lógica puede quedar pendiente. |
| Excepción y evaluación de respuesta | La excepción conserva evidencias, alternativas, resolución y responsable. Laravel registra puntos por ítem y criterio aplicando la regla emitida a evidencia elegible o evaluación manual autorizada. |
| Calificación, revisión y auditoría | La identidad lógica conserva sus revisiones, valores, reglas, evidencias, actor, fecha y hora, motivo y estados de confirmación y publicación. Cada operación oficial deja un evento de auditoría. |

```mermaid
erDiagram
    USUARIO ||--o{ PREGUNTA_BANCO : posee
    PREGUNTA_BANCO ||--|{ REVISION_PREGUNTA : versiona
    REVISION_PREGUNTA o|--o{ ITEM_SNAPSHOT : origina
    EXAMEN ||--|{ VERSION_EXAMEN : versiona
    VERSION_EXAMEN ||--|{ ITEM_SNAPSHOT : conserva
    VERSION_EXAMEN ||--o{ EVALUACION_AGRUPADORA : se_utiliza_en
    EVALUACION_AGRUPADORA ||--|{ APLICACION_SECCION : agrupa
    OFERTA_ACADEMICA ||--o{ APLICACION_SECCION : contextualiza
    EVALUACION_AGRUPADORA ||--o{ PARTICIPACION : registra
    ESTUDIANTE_EXTERNO ||--o{ PARTICIPACION : identifica
    PARTICIPACION ||--o{ PARTICIPANTE_SECCION : conserva_pertenencias
    APLICACION_SECCION ||--o{ PARTICIPANTE_SECCION : conserva_padron
    APLICACION_SECCION ||--o{ EMISION : documenta
    VERSION_EXAMEN ||--o{ EMISION : fija_contenido
    EMISION ||--|{ HOJA : genera
    PARTICIPANTE_SECCION ||--o{ HOJA : recibe
    HOJA ||--|{ PAGINA_LOGICA : define
    PARTICIPANTE_SECCION ||--o| CALIFICACION : sustenta
    CALIFICACION ||--|{ REVISION_CALIFICACION : conserva
    LOTE ||--o{ RECEPCION : agrupa
    ORIGINAL ||--o{ RECEPCION : es_referenciado
    ORIGINAL ||--o{ PAGINA_FISICA : contiene
    ORIGINAL ||--o{ INTENTO_OMR : se_procesa_en
    PAGINA_LOGICA o|--o{ PAGINA_FISICA : recibe_capturas_atribuidas
    PAGINA_FISICA ||--o{ EVIDENCIA : origina
    INTENTO_OMR ||--o{ LECTURA : produce
    EVIDENCIA ||--o{ LECTURA : respalda
    EXCEPCION }o--|{ EVIDENCIA : examina
```

`ITEM_SNAPSHOT` es la instantánea inmutable usada por la versión del examen. Su `REVISION_PREGUNTA` de origen es opcional: existe cuando la pregunta se guardó en el banco o se seleccionó desde él, y falta cuando la pregunta nació solo dentro del examen. El borrado lógico de una pregunta guardada no elimina revisiones ni instantáneas referenciadas.

**Contrato conceptual mínimo de instantánea (compartido EXM/BNK):** enunciado, tipo, opciones o estructura de respuesta, respuestas correctas o clave esperada, puntuación asignada, configuración de evaluación, rúbrica y criterios, adjuntos necesarios, e identificación de origen y revisión cuando corresponda. EXM-01A puede crear borradores con preguntas nuevas; EXM-01B aplica validación compartida; EXM-01C usa el guardado opcional del Banco; EXM-01D/EXM-04 congelan la instantánea. El mínimo para comenzar es capturar y congelar estos campos; BNK-04 completa el ciclo de revisiones, reclasificación, retiro/archivo y auditoría.

## Integridad y concurrencia

| Control | Regla de diseño |
|---|---|
| Contexto coherente | Las referencias de PostgreSQL deben asegurar que emisión y participante pertenecen a la misma aplicación, que su agrupadora coincide y que se conserva la versión emitida. Una hoja nunca cambia retroactivamente de contexto. |
| Participación y nota | Identificar una participación por estudiante verificado y agrupadora, y un participante de sección por participación y aplicación. **ID-10 mantiene una sola nota oficial vigente por estudiante y aplicación.** El control agrupador detecta dobles apariciones y bloquea una oficialización afectada. La unidad oficial sigue pendiente y no se habilitan confirmaciones parciales por esta estructura. |
| Hoja vigente y conflicto | ID y QR únicos. Cada página lógica es única dentro de su hoja. Proponer unicidad parcial de una hoja vigente ordinaria por participante de sección. Una segunda pretensión de validez se conserva como evidencia de conflicto, bloqueada para oficializar. Ni el orden de llegada ni la confianza OMR deciden qué hoja utilizar. |
| Reposición y oficialización | Coordinar ambas operaciones en Laravel sobre la misma participación afectada y revalidar hoja y revisión esperadas dentro de la transacción. Si la invalidación se confirma primero, se bloquea oficializar con esa hoja. Si se confirma primero la nota, la reposición se deriva al procedimiento excepcional de ID-08. |
| Corrección | CV-08 conserva la misma identidad de calificación. Una corrección autorizada puede cambiar de 60 a 70 mediante otra revisión oficial. Se conservan ambos valores, evidencias, motivo, responsable, fecha y hora y estados. La revisión anterior sigue consultable y la publicada sigue vigente hasta publicar el cambio o aplicar una disposición autorizada. |

Si un estudiante aparece en dos ofertas del mismo bloque, se conservan ambas pertenencias observadas bajo una participación. Laravel bloquea la emisión ordinaria u oficialización que dependa de una atribución disputada. La resolución de traslados, la sección elegible y los efectos sobre notas existentes requieren una política autorizada.

## Emisión y reposición

1. Laravel verifica permisos, padrón vigente y compatibilidad de las ofertas. La emisión conserva las referencias y el contexto tal como fueron verificados.
2. Emitir fija la versión de contenido y el mapa de hojas. Cada hoja se vincula a su participante de sección. Un reintento de la misma emisión recupera las identidades registradas.
3. Reimprimir conserva la hoja, el QR y la emisión. El docente coteja cuadernillo y hoja antes de distribuir.
4. Una reposición ordinaria autorizada por el docente responsable registra **una emisión individual de reposición**. Conserva estudiante, aplicación, versión y relación con la hoja anterior. Laravel activa la nueva hoja e invalida la anterior en la misma transacción, con motivo y auditoría. Un fallo conserva la vigencia previa. Si una operación concurrente cambió la hoja esperada, se vuelve a revisar y se evita una sustitución silenciosa.
5. Una hoja invalidada tardía se excluye. Su llegada por sí sola no bloquea una reposición elegible. Si la hoja ya respalda una nota oficial, se aplica ID-08 y se conserva el historial hasta una resolución autorizada.

## Recepción y procesamiento OMR

1. **Recibir en línea.** Laravel verifica contexto y permisos y guarda el original privado. Registra recepción, auditoría, trabajo lógico y evento de outbox en una transacción. El comprobante se emite tras confirmar. Un objeto guardado sin recepción confirmada queda fuera del procesamiento y sujeto a reconciliación.
2. **Despachar y reconocer.** Un trabajador Laravel accede al servicio OMR con la identidad de intento, huella, configuración y acceso acotado al original. Un PDF puede contener páginas de varias hojas y estudiantes. Python devuelve observaciones y diagnósticos por página y región.
3. **Validar y atribuir.** Laravel verifica intento, hoja, aplicación, versión, plantilla y región. Un QR no resuelto deja evidencia sin atribución. Una página faltante no equivale a un blanco. Una captura técnicamente inutilizable exige recaptura. La incertidumbre académica conserva evidencia y pasa a revisión.
4. **Evaluar.** Solo la evidencia elegible puede incorporarse al cálculo de Laravel. Se conservan las unidades aceptadas en lotes parciales. Fallos técnicos y reintentos no revierten el avance ni eliminan originales. Confirmar y publicar son transiciones académicas separadas.

| Caso | Identidad y efecto |
|---|---|
| Reenvío de la misma operación | Misma clave, contexto y contenido devuelven la recepción registrada. Un cambio incompatible se rechaza. Un archivo idéntico en otro lote conserva su recepción sin duplicar el original ni el trabajo equivalente dentro del ámbito autorizado. |
| Repetición del mismo intento | Mantiene identidad y configuración. Si se pierde la respuesta, se puede repetir el reconocimiento. Laravel aplica la evidencia elegible como máximo una vez. |
| Reprocesamiento explícito | Crea otro intento sobre el mismo original y la plantilla emitida. No elimina ni sustituye una lectura anterior. Las discrepancias pasan a revisión. |
| Otra captura de la misma página | Conserva su procedencia. La página lógica cuenta una sola vez. Las discrepancias que puedan afectar el resultado se bloquean hasta resolverlas. |
| Interrupción de envío | Solo para un envío iniciado en línea, Flutter puede conservar temporalmente el original protegido y la misma clave. Consulta el estado antes de reenviar cuando corresponda. La purga local al confirmar, cancelar o vencer preserva lo recibido por Laravel. |

## Módulos Laravel

| Módulo | Autoridad y servicios | Dependencias y límites |
|---|---|---|
| Acceso institucional | Autenticar, autorizar por recurso y administrar concesiones. | Puede verificar vínculos docentes. La gestión de cuentas no concede facultades académicas. |
| Integración académica | Consultar referencias, ofertas asignadas y padrón verificable. | Usa un adaptador de solo lectura. No escribe en Cuaderno de Notas. |
| Banco privado | Guardar opcionalmente preguntas nuevas, consultar y filtrar por propietario, versionar y entregar instantáneas. | Autoriza siempre por `owner_user_id`. No comparte, no publica y no cambia contenido emitido. Expone reglas de dominio de preguntas como servicio compartido con Exámenes para no duplicar validaciones. La compartición institucional está fuera del alcance inicial. |
| Exámenes y emisión | Crear exámenes directamente, agregar preguntas nuevas, usar el banco privado cuando exista, fijar versión, registrar aplicación y padrón, emitir, reimprimir y reponer. | El editor puede crear y validar preguntas sin depender de preguntas guardadas. Consume el servicio compartido de reglas; solicita al Banco solo el guardado opcional o la recuperación de preguntas propias. Congela instantáneas mediante el contrato compartido. Las excepciones que afecten respaldo oficial se tramitan conforme a D-05. |
| Recepción y OMR | Acreditar recepción, preservar originales, despachar, reconciliar y validar observaciones. | Consulta emisión y vigencia. Python recibe acceso acotado al original y no gobierna el expediente. |
| Excepciones | Abrir casos, determinar alcance del bloqueo y registrar resoluciones autorizadas. | Consulta evidencia y contexto. La escritura de una transición la realiza el módulo responsable. |
| Evaluación y calificaciones | Puntuar, revisar, confirmar, publicar internamente y corregir. | Consume reglas emitidas y evidencia validada. Vuelve a comprobar vigencia y bloqueos en la transición oficial. |
| Informes y auditoría | Consultar resultados e historial autorizados y conservar eventos. | No abre acceso a notas por el solo hecho de tener permiso de auditoría. Los eventos obligatorios se registran con la transición que acreditan. |

Web, API y trabajadores comparten servicios de dominio. Los módulos intercambian consultas y operaciones por contratos internos. Las invariantes que gobiernan una nota se comprueban en Laravel dentro de la transición. Los eventos asíncronos sirven para el despacho y la recuperación.

## Cuaderno de Notas

Laravel media consultas de solo lectura con autorización por docente y oferta. Se debe verificar el vínculo de cuenta, la autenticación, los permisos, la paginación, la completitud y el significado de matrícula activa. Un estudiante activo por sección no acredita matrícula activa. Las rutas informadas en D-01 siguen sin verificar en producción ni probar desde exam-omr. La ruta específica de padrón que allí se menciona sigue siendo una propuesta.

Flutter carece de credenciales administrativas. Al emitir se conserva el padrón verificado y su contexto. Un código externo reutilizado o un traslado no reasigna hojas ni notas históricas. Si falta padrón verificable se bloquea la nueva emisión afectada mientras la contingencia siga pendiente. El docente transcribe las calificaciones definitivas de forma manual.

## Matriz de permisos

**Sí** indica facultad ordinaria dentro del ámbito autorizado. **P** indica una concesión específica pendiente de validación institucional. **—** indica ausencia de facultad ordinaria.

| Facultad | Administración institucional | Administración de accesos | Docente responsable | Evaluador delegado | Tecnología | Auditor |
|---|---|---|---|---|---|---|
| Configuración institucional | P | — | — | — | — | — |
| Cuentas, roles y revocaciones | — | P | — | — | — | — |
| Guardar, editar y reutilizar preguntas en banco privado | — | — | Sí, solo sobre las propias | — | — | — |
| Compartir preguntas autorizadas | Fuera del alcance inicial | Fuera del alcance inicial | Fuera del alcance inicial | Fuera del alcance inicial | Fuera del alcance inicial | Fuera del alcance inicial |
| Preparar, emitir y autorizar reposición ordinaria | — | — | Sí | — | — | — |
| Capturar y evaluar manualmente | — | — | Sí | P | — | — |
| Revisar dudas de lectura | — | — | Sí, según política | P | — | — |
| Resolver conflictos de identidad o respaldo oficial | P, con facultad separada | — | P, con facultad separada | — | — | — |
| Confirmar, publicar, consultar resultados y corregir | — | — | Sí, bajo las reglas aplicables | — | — | — |
| Impresión asistida y diagnóstico | — | — | Sí, impresión propia | — | P, PDF autorizado o telemetría | — |
| Consultar auditoría | P, de su ámbito | P, de accesos | Trazabilidad propia | — | P, técnica | P, ámbito específico |

El acceso a una operación no concede las restantes. La institución debe definir quién otorga facultades excepcionales y cómo se evita que la administración de cuentas se convierta en autoasignación de autoridad académica.

## Tensiones y decisiones abiertas

| Tema | Reconciliación y validación pendiente |
|---|---|
| DP-05 frente a DP-09 | El banco privado progresivo es el alcance inicial. La compartición institucional descrita por DP-05 queda diferida por la resolución de A-06 del responsable del proyecto. No se inventan permisos de publicación ni custodia de contenido compartido. |
| Instantánea frente a banco editable | Editar, retirar o archivar una pregunta guardada no altera la instantánea de una versión emitida. Los adjuntos inmutables referenciados se conservan mientras exista esa referencia. |
| ID-10 y dos pertenencias | Unicidad oficial por aplicación y bloqueo transversal por conflicto cumplen funciones distintas. La política sobre traslados, equivalencia y unidad de confirmación y publicación sigue pendiente. |
| Una hoja ordinaria y dos hojas en conflicto | La unicidad controla la vigencia ordinaria. Las reclamaciones incompatibles se conservan en la excepción y bloquean la nota afectada. Probar reposición concurrente, llegada tardía e invalidación simultánea con confirmación. |
| Autoridad y revisión oficial | La facultad ordinaria del docente se conserva. Identidad, respaldo oficial y efectos de una invalidación requieren autoridad excepcional. Validar escala, corrección y conciliación de notas transcritas. |
| Dependencias externas y custodia | Verificar padrón y credenciales en entorno autorizado, resolver contingencia y aprobar custodia, retención, impresión asistida, auditoría y delegaciones. |
| Piloto y capacidad | Validar Letter y A4, Android, escáner y carga web. Medir por separado lectura y atribución. Probar pérdida de comprobante, reprocesamiento y restauración. Tecnología acepta técnicamente el piloto. La institución conserva la aceptación académica y operativa. |
