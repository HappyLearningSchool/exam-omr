# Revisión y aprobación institucional de exam-omr

**Estado del documento** — Especificación completa aprobada institucionalmente (GOV-01, 2026-12-15). A-06 y D-01 a D-10 tienen registro del responsable del proyecto (Jheinel Brown, 15/12/2026) con evidencia por decisión; quedan pendientes las validaciones institucionales/técnicas indicadas en cada ficha.\
**Preparado el** — 2026-12-01\
**Actualización del producto** — 2026-12-15. DP-09 acota el alcance inicial a exámenes creados directamente y banco privado alimentado por guardado optativo. Las respuestas originales del propietario sobre DP-05 se conservan como antecedente. A-06 quedó registrada: se difiere DP-05 para fase posterior y se adopta DP-09 para el MVP inicial.
**Registro GOV-01** — Responsable aprobación spec: Federico Esteve (Encargado de TI). Fecha comunicada: 15/12/2026. Alcance: aprobación de la especificación completa de exam-omr, incluyendo `spec.md` y documentos relacionados. Evidencia comunicada: confirmación de aprobación institucional comunicada por el responsable indicado. Registro de A-06/D-01 a D-10: Jheinel Brown (responsable del proyecto/técnico según decisión), 15/12/2026, con evidencia documental por decisión. Este registro no constituye aprobación institucional individual no documentada ni autoriza operaciones administrativas, creación de cuentas, asignación de permisos o modificaciones de infraestructura. Ver [GOV-01](../../docs/gov-01-aprobacion-institucional.md).

## Objetivo y alcance

Registrar las respuestas de la institución sobre la primera versión operativa (MVP). El sistema permite preparar exámenes en papel, generar cuadernillos y hojas personalizadas con QR, digitalizar las respuestas, reconocer marcas (OMR), aplicar evaluación automática, manual o mixta y publicar notas con historial.

La propuesta original incluía un padrón mínimo consultado en Cuaderno de Notas en solo lectura mediante Laravel, banco personal e institucional, una variante fija por versión, captura móvil en línea y carga web, reposición ordinaria, corrección puntual autorizada e informes básicos. Según DP-09, el alcance inicial usa exámenes creados directamente y un banco privado por docente; el banco institucional queda diferido por A-06. La gestión académica completa en exam-omr y la escritura automática de notas en Cuaderno de Notas quedan fuera del MVP. El docente transcribe las notas manualmente. El profesor autorizado conserva la confirmación y publicación ordinarias de sus evaluaciones.

Fuentes de revisión. [Especificación aprobada](spec.md) · [Decisiones D-01 a D-10](decisiones-pendientes.md) · [Cierre funcional del MVP](cierre-mvp.md) · [Lista de calidad](checklists/requirements.md) · [Constitución v1.0.0](../../.specify/memory/constitution.md)

## Decisiones del proyecto

El [registro de respuestas y evidencias](decisiones-pendientes.md#d-01-a-d-10--respuestas-registradas) corresponde a Jheinel Brown, con fecha de registro 15/12/2026. Actúa como responsable técnico en D-04, D-07, D-09 y D-10 y como responsable del proyecto en las demás. «Definida» indica una decisión del proyecto. El estado institucional se consigna por separado en cada ficha.

**A-06 · Resuelta por el responsable del proyecto.** Se adopta DP-09 para el MVP inicial y se difiere DP-05 como antecedente para una posible fase posterior. FR-002 y BNK-03 quedan fuera del MVP inicial. Evidencia: [decisión de diseño](../../docs/decision-diseno-banco-preguntas.md), [especificación](spec.md) y DP-09. Esta resolución no constituye aprobación institucional individual.

| Decisión | Definición vigente | Fichas y requisitos | Validación restante |
|---|---|---|---|
| D-01 | Cuaderno de Notas en solo lectura; sin modificar registros ni escribir notas automáticamente. | A-01 a A-03 · FR-028 | Acceso autorizado, identificadores, paginación y contingencia. |
| D-02 | Banco privado progresivo. Guardado voluntario por pregunta, desactivado por defecto. Lo no guardado queda en el examen. Se preservan exámenes e historial al editar, retirar o archivar. | B-01 a B-03 · FR-001, FR-009, FR-030, BP-10, A-06 | Custodia y retención institucional del banco privado. |
| D-03 | Secciones del mismo curso y asignatura. QR por estudiante, examen, versión y documento; reemplazos trazables e invalidables. | C-01 a C-03 · FR-008 a FR-012 | Equivalencia, publicación y procedimiento de excepciones. |
| D-04 | Plantilla controlada y versionada. Laravel gestiona examen y documentos. Python, FastAPI y OpenCV devuelven lecturas por contrato, sin acceso directo a la base ni autoridad sobre notas oficiales. | C-02, F-01, F-02 · FR-011, FR-017, FR-018, RNF-004 | Probar contrato, geometría y formatos. |
| D-05 | Revisar inválidos, duplicados, reemplazos e inconsistencias sin oficialización automática. Conservar originales, historial, rechazos y acciones. | C-03, D.01, D.06 · EX-01 a EX-10, FR-012, FR-025 | Autoridades, evidencia admisible y retención. |
| D-06 | Laravel calcula y registra en escala institucional. Ausencia sin cero automático. Una nota vigente por estudiante y aplicación; correcciones con motivo, responsable e historial. | D.01 a D.06 · FR-020 a FR-026, EA-04, CV-08 | Escala concreta, conversión, redondeo y políticas de corrección. |
| D-07 | Flutter en línea para cámara y operaciones docentes autorizadas; reintentos idempotentes, sin modo desconectado. | E-01, E-02, F-03 · FR-014 a FR-016, RNF-002 | Equipos, conectividad y recuperación en campo. |
| D-08 | Informes internos de exámenes, evaluaciones, resultados y progreso de corrección según permisos. No sustituyen el registro de Cuaderno de Notas. | D.04, E-03, E-04 · FR-027, INF-01 a INF-09 | Permisos y retención. |
| D-09 | Laravel modular como autoridad de negocio, Vue 3 con Inertia.js, Flutter, Python con FastAPI y OpenCV, PostgreSQL, almacenamiento privado y procesamiento asíncrono cuando corresponda. | F-03, F-04 · [Arquitectura](architecture.md), RNF-001 a RNF-006 | Alojamiento, presupuesto, continuidad y pruebas de recuperación. |
| D-10 | Definición conceptual: comprobar calidad y legibilidad antes de aceptar lecturas. Las ambiguas requieren revisión humana, nunca nota oficial automática. | F-01 a F-04 · OM-01 a OM-11, SC-008 | Medir y validar umbrales, tolerancias y criterios cuantitativos antes de producción. |

## Cómo responder

Complete únicamente las validaciones institucionales pendientes que correspondan al alcance vigente. No se solicita repetir las decisiones del proyecto. Para la respuesta institucional use **Pendiente**, **Aprobada**, **Rechazada** o **Requiere revisión**. Indique nombre, cargo, fecha de aprobación cuando corresponda, condiciones y referencia de evidencia. Las claves de ficha son independientes del registro técnico: por ejemplo, D.02 trata la escala de D-06.

Las respuestas pueden indicar los nombres de políticas o documentos internos. Evite incluir aquí listados de estudiantes, notas individuales o capturas de evaluaciones.

Las respuestas del propietario se registran en cada ficha como dirección del producto. Los campos de respuesta, estado, responsable y fecha de aprobación institucional siguen pendientes. Las preguntas y recomendaciones del formulario original se conservan como antecedente: cuando difieran, la respuesta del propietario documenta la dirección vigente del producto.

## Prioridades para la revisión

| Momento | Qué debe resolverse |
|---|---|
| Flujo ordinario | Validar identidad y acceso al padrón, asignaciones, custodia privada, cotejo, reglas de participación, escala, docentes autorizados, destinatarios, corrección puntual y condiciones de uso móvil e informes. Los permisos de compartición quedan fuera del MVP por A-06. |
| Uso real después del piloto | Equipos, formatos de papel, conectividad, precisión y calidad aceptables, recuperación, custodia y persona responsable de aceptar los resultados. Esta aceptación se registra por separado de la aprobación funcional. |
| Puede diferirse o quedar bloqueado por caso | Exportación de resultados, fuera del MVP, avisos externos, reapertura excepcional, trabajo autónomo sin conexión, descartado del MVP, analítica avanzada y variantes múltiples si basta una variante fija. Las excepciones de identidad y vigencia pueden permanecer bloqueadas hasta contar con evidencia y autoridad. |

## A. Datos e identidad académica

### A-01 — Fuente del padrón

**Respuesta del propietario.** Cuaderno de Notas desde el MVP, mediante lectura mediada por Laravel. Sustituye el aplazamiento de DA-02. Contrato, permiso y contingencia pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (validación técnica/autorización institucional pendiente).

¿Qué archivo y qué área pueden certificar la lista de estudiantes, docentes, cursos, secciones y asignaciones? Indique origen, fecha de corte y frecuencia de actualización.

- **Recomendación técnica.** Cargar manualmente un CSV o XLSX certificado. Preferir una exportación autorizada. Si no existe, usar un archivo verificado por la institución.
- **Responsable de aprobar.** Dirección o responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea la importación con datos reales y la emisión de hojas a participantes elegibles.
- **Definición del proyecto.** Cuaderno de Notas será la fuente académica de consulta para los datos autorizados. La integración será exclusivamente de lectura. exam-omr no modificará registros ni escribirá calificaciones automáticamente en Cuaderno de Notas. Pendiente verificación técnica/autorización institucional de acceso, permisos, IDs, paginación y contingencia.
- **Estado del proyecto.** Definida (responsable del proyecto; pendiente validación institucional/técnica indicada).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. No constituye aprobación institucional independiente. No autoriza acceso real ni operaciones administrativas.
- **Referencia de trazabilidad.** D-01 · FR-028
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y documentación de integración.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### A-02 — Identificadores y duplicados

**Respuesta del propietario.** Usar IDs externos académicos, con matrícula auxiliar. Verificar estabilidad, unicidad y reutilización. Mantener IDs de exam-omr e historial.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (validación técnica pendiente).

¿Qué códigos identifican de forma estable a cada estudiante, docente, curso y sección? ¿Quién verifica un duplicado o un código reutilizado?

- **Recomendación técnica.** Si no hay claves estables, verificar el alta y usar identificadores internos en las cargas posteriores. Un código en conflicto queda en revisión. Un traslado conserva la sección histórica de las hojas y notas emitidas.
- **Responsable de aprobar.** Responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea la atribución de los registros afectados. La coincidencia de nombre no resuelve la identidad.
- **Definición del proyecto.** Se usarán identificadores externos académicos de Cuaderno de Notas como referencia de consulta, conservando IDs/historial de exam-omr. La verificación de estabilidad, unicidad, reutilización y tratamiento de duplicados sigue pendiente de validación técnica y confirmación institucional.
- **Estado del proyecto.** Definida (responsable del proyecto; pendiente validación técnica/institucional indicada).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. No sustituye certificación institucional de identificadores.
- **Referencia de trazabilidad.** D-01, D-05 · FR-028, EX-08
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y documentación de integración.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### A-03 — Preparación, importación y corrección

**Respuesta del propietario.** La administración académica queda en Cuaderno de Notas. El profesor transcribe las notas. Falta designar responsables de acceso, corrección y contingencia.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (responsables operativos/contingencia pendientes).

¿Quién prepara, importa, confirma y corrige el padrón? Indique si una persona puede ejercer varias funciones, qué cambios se permiten y quién accede a los archivos originales.

- **Recomendación técnica.** Mostrar los cambios antes de aplicarlos, registrar quién los confirma y conservar el historial de correcciones. Una fila omitida no desactiva un registro.
- **Responsable de aprobar.** Dirección o responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea una importación o corrección sin responsable autorizado.
- **Definición del proyecto.** La administración académica permanece en Cuaderno de Notas; exam-omr consume datos autorizados en solo lectura y no corrige el padrón fuente. La transcripción de notas finales a Cuaderno de Notas será manual por el docente. Falta designar responsables institucionales de acceso, corrección y contingencia.
- **Estado del proyecto.** Definida (responsable del proyecto; pendientes responsables institucionales/contingencia).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. No nombra responsables institucionales ni autoriza accesos.
- **Referencia de trazabilidad.** D-01 · FR-008, FR-028
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y documentación de integración.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## B. Banco de preguntas y permisos

Las fichas B-01 a B-03 se conservan con las respuestas originales sobre DP-05. La respuesta del propietario del 2026-12-15 cambia el alcance inicial del MVP conforme a DP-09: no hay banco institucional, publicación ni colecciones compartidas. Estas notas son dirección de producto documentada; no sustituyen una respuesta institucional ni aprueban por sí solas el cambio de DP-05.

### B-01 — Administración del banco compartido

**Respuesta del propietario.** Docentes autorizados comparten sin administrador central ordinario. Pueden descargar su PDF. Tecnología puede asistir en la impresión.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (alcance MVP privado; compartición diferida por A-06).

**Actualización del propietario (2026-12-15).** Para el alcance inicial, cada profesor guarda y administra solo sus preguntas privadas. La clasificación obligatoria de lo guardado es asignatura, curso, unidad o tema y tipo; la dificultad es opcional. No hay colecciones compartidas ni administrador central de publicación. DP-05 queda como antecedente diferido por A-06.

¿Quién administra las colecciones y la clasificación por asignatura, curso, unidad y tema? ¿Publicar en el banco exige revisión de otra persona?

- **Recomendación técnica.** Conservar el banco personal privado y nombrar a responsables de las colecciones compartidas. Usar el proceso de publicación que apruebe la institución.
- **Responsable de aprobar.** Dirección académica o responsable designado del banco.
- **Si sigue pendiente o se rechaza.** Bloquea el uso compartido de contenido que carezca de un ámbito o responsable autorizado.
- **Definición del proyecto.** No hay banco institucional compartido en el MVP inicial. Cada profesor guarda y administra solo sus preguntas privadas; clasificación obligatoria: asignatura, curso, unidad o tema y tipo; dificultad opcional. No hay colecciones compartidas ni publicación. DP-05 se difiere como antecedente para fase posterior.
- **Estado del proyecto.** Definida para MVP (responsable del proyecto; compartición institucional diferida por A-06).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Resolución de alcance registrada por responsable del proyecto; no se atribuye aprobación institucional individual no documentada. FR-002 y BNK-03 permanecen fuera del MVP inicial.
- **Referencia de trazabilidad.** D-02, DP-05, DP-09, A-06 · FR-001, FR-002, FR-030, BP-01 y BP-10
- **Evidencia.** `docs/decision-diseno-banco-preguntas.md`, FR-030, BP-10 y DP-09.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### B-02 — Permisos por acción

**Respuesta del propietario.** Consultar, reutilizar, editar y publicar según permisos. Retirada, archivo y administración siguen pendientes.

**Clasificación de la respuesta.** Definida para MVP por el responsable del proyecto (matriz compartida diferida por A-06).

**Actualización del propietario (2026-12-15).** En el alcance inicial, solo el propietario consulta, reutiliza, edita, retira y archiva sus preguntas guardadas. No existen operaciones de consulta entre docentes, reutilización institucional, publicación ni colecciones compartidas. La matriz de permisos compartidos de DP-05 queda diferida por la resolución de A-06; no se crean permisos nuevos por esta actualización.

Indique qué roles pueden consultar, reutilizar, editar, compartir o publicar, retirar y archivar preguntas y colecciones. Indique a qué asignaturas, cursos o grupos se aplica cada permiso.

- **Recomendación técnica.** Asignar permisos por acción. Poder consultar una pregunta no da permiso para editarla o reutilizarla. Revisar también el acceso a los adjuntos y a cada pregunta de una colección.
- **Responsable de aprobar.** Dirección académica o responsable designado de permisos.
- **Si sigue pendiente o se rechaza.** Las acciones sin permiso expreso quedan bloqueadas. La falta de una matriz mínima impide habilitar el banco compartido propuesto.
- **Definición del proyecto.** Solo el propietario puede consultar, reutilizar, editar, retirar y archivar sus preguntas guardadas. No existen operaciones de consulta entre docentes, reutilización institucional, publicación ni colecciones compartidas. No se crean permisos nuevos por esta actualización.
- **Estado del proyecto.** Definida para MVP (responsable del proyecto; matriz compartida diferida por A-06).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** La matriz de permisos compartidos de DP-05 queda diferida. Cualquier permiso compartido futuro requiere una nueva decisión de alcance y la aprobación correspondiente.
- **Referencia de trazabilidad.** D-02, DP-05, DP-09, A-06 · BP-02 a BP-04, BP-10
- **Evidencia.** `docs/decision-diseno-banco-preguntas.md`, FR-030, BP-10 y DP-09.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### B-03 — Custodia cuando un docente se desvincula

**Respuesta del propietario.** El contenido compartido permanece con autoría, versiones e historial. Se revoca el acceso al salir. Custodia y retención pendientes.

**Clasificación de la respuesta.** Definida para MVP por el responsable del proyecto (custodia institucional a documentar).

**Actualización del propietario (2026-12-15).** No hay contenido compartido en el alcance inicial. Al perder acceso, el docente deja de consultar y reutilizar su banco privado; los exámenes emitidos conservan sus instantáneas y adjuntos necesarios. La custodia y retención del banco privado siguen pendientes. La custodia de contenido compartido de DP-05 se tramita solo si se autoriza una fase posterior.

¿Quién custodia las preguntas, colecciones y archivos compartidos cuando el docente pierde acceso? Indique quién puede conservarlos, retirarlos o administrarlos y durante cuánto tiempo.

- **Recomendación técnica.** Revocar accesos, preservar autoría y versiones, mantener privado el contenido personal y asignar un responsable para el contenido compartido. Los exámenes existentes conservan la copia de la pregunta que usaron.
- **Responsable de aprobar.** Dirección académica y responsable designado de custodia.
- **Si sigue pendiente o se rechaza.** Un recurso sin custodio queda sin administración autorizada. Esto no altera exámenes ya emitidos.
- **Definición del proyecto.** No hay contenido compartido en el alcance inicial. Al perder acceso, el docente deja de consultar y reutilizar su banco privado; los exámenes emitidos conservan instantáneas y adjuntos necesarios. La custodia/retención institucional del banco privado queda pendiente de documentación formal. La custodia de contenido compartido de DP-05 se tramita solo si se autoriza una fase posterior.
- **Estado del proyecto.** Definida para MVP (responsable del proyecto; custodia/retención institucional pendiente de documentar).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No se autoriza borrado de historial ni de instantáneas de exámenes emitidos.
- **Referencia de trazabilidad.** D-02, DP-05, DP-09, A-06 · BP-05, BP-08, BP-09, FR-009, FR-030
- **Evidencia.** `docs/decision-diseno-banco-preguntas.md`, FR-030, BP-10 y DP-09.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## C. Exámenes y hojas de respuestas

### C-01 — Una variante fija por versión

**Respuesta del propietario.** Una versión fija por emisión, sin múltiples variantes ni aleatorización. Cambios posteriores, cupos y duración pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Basta un orden fijo de preguntas y opciones en cada versión? Indique si fecha o duración tienen efectos académicos, si acepta los cupos propuestos por dificultad y qué cambios se permiten tras emitir.

- **Recomendación técnica.** Usar una variante fija, mostrar y validar los cupos antes de seleccionar y conservar lo emitido. Si cambia contenido, orden o clave, generar otra versión y evitar cambios automáticos en hojas ya entregadas.
- **Responsable de aprobar.** Dirección académica o responsable de evaluaciones designado.
- **Si sigue pendiente o se rechaza.** Si una variante fija no basta o las reglas de cambio quedan abiertas, el alcance de emisión todavía requiere revisión.
- **Definición del proyecto.** Un examen podrá aplicarse a varias secciones del mismo curso y asignatura, pero no a cursos diferentes. La emisión usa versión/documento identificable; los documentos reemplazados conservan historial y pueden invalidarse.
- **Estado del proyecto.** Definida (responsable del proyecto).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. Reglas institucionales de equivalencia/publicación/excepciones siguen sujetas a validación donde aplique.
- **Referencia de trazabilidad.** D-03 · EVX-01, EVX-02, EVX-04 a EVX-07
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de exámenes y generación de hojas.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### C-02 — Cotejo de cuadernillo y hoja

**Respuesta del propietario.** El docente responsable coteja el material. Tecnología puede ayudar sin facultad académica.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Quién comprueba antes de entregar que la versión y la variante impresas del cuadernillo coinciden con la hoja? ¿Qué debe hacer si difieren?

- **Recomendación técnica.** Cotejar las referencias visibles en el punto de entrega y separar el material incompatible. El QR identifica la hoja, pero no comprueba qué cuadernillo recibió el estudiante.
- **Responsable de aprobar.** Responsable institucional de aplicación de exámenes.
- **Si sigue pendiente o se rechaza.** Sin un procedimiento, puede entregarse una hoja válida con un cuadernillo incorrecto. Es una condición del uso real.
- **Definición del proyecto.** Se generarán hojas personalizadas por estudiante con código QR que identifique estudiante, examen, versión y documento. El cotejo operativo previo a la entrega sigue siendo control requerido; el QR identifica el documento pero no sustituye el cotejo físico.
- **Estado del proyecto.** Definida (responsable del proyecto; procedimiento operativo de aplicación pendiente de formalización institucional).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. No designa responsables institucionales de aplicación.
- **Referencia de trazabilidad.** D-03, D-04 · EVX-06, EVX-10
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de exámenes y generación de hojas.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### C-03 — Reimpresión y reposición

**Respuesta del propietario.** Solo el docente responsable autoriza la reposición ordinaria. Nuevo QR e invalidación atómica del original. Impresión asistida y casos oficiales pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (casos excepcionales institucionales pendientes).

¿Quién puede reimprimir una hoja vigente o reemplazarla antes de oficializar? Indique motivos, registro mínimo y quién autoriza excepciones.

- **Recomendación técnica.** Reimprimir conserva la hoja y el QR. Reponer emite un QR nuevo, invalida el original cuando corresponde y registra el motivo. Una solicitud que afecta una nota oficial sigue D-06 y D-05.
- **Responsable de aprobar.** Dirección académica o responsable de evaluaciones designado.
- **Si sigue pendiente o se rechaza.** Sin facultad aplicable se bloquea la reposición afectada. Una hoja invalidada no sirve para una nueva calificación oficial.
- **Definición del proyecto.** Los documentos reemplazados conservarán su historial y podrán invalidarse. La reposición/reemplazo debe preservar trazabilidad e invalidar el documento anterior cuando corresponda; no produce calificación oficial automática.
- **Estado del proyecto.** Definida (responsable del proyecto; autoridades excepcionales institucionales pendientes).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. Casos que afecten notas oficiales siguen D-05/D-06.
- **Referencia de trazabilidad.** D-03, D-05 · EVX-08, EX-02 a EX-04
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de exámenes y generación de hojas.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## D. Evaluación y expediente oficial

### D.01 — Ausencias, exclusiones e inválidas

**Respuesta del propietario.** El docente registra ausencia o exclusión explícitamente. Falta de hoja no genera cero. Inválidas y ambiguas van a revisión sin puntuar mientras estén pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (reglas institucionales específicas pendientes).

¿Cómo se justifica una ausencia, una recuperación o una exclusión? ¿Quién decide esos casos y cómo se puntúan las respuestas inválidas identificadas y los blancos en preguntas manuales?

- **Recomendación técnica.** Registrar cada situación y su motivo. Una hoja faltante no acredita ausencia, un pendiente no equivale a cero y una lectura dudosa va a revisión. Aplicar únicamente la regla académica aprobada.
- **Responsable de aprobar.** Dirección académica o autoridad delegada para evaluación.
- **Si sigue pendiente o se rechaza.** Bloquea confirmar cuando el conjunto contiene casos sin regla o resolución aplicable.
- **Definición del proyecto.** Los documentos inválidos, duplicados, reemplazados o con inconsistencias no producirán calificaciones oficiales automáticamente. Las excepciones irán a revisión. Una respuesta ausente no se interpretará automáticamente como cero sin aplicar las reglas correspondientes. Se conservarán originales, historial de procesamiento, motivos de rechazo y acciones realizadas.
- **Estado del proyecto.** Definida (responsable del proyecto; reglas institucionales específicas pendientes).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Registro de decisión del responsable del proyecto. No sustituye reglamento institucional de evaluación.
- **Referencia de trazabilidad.** D-05, D-06 · EA-01 a EA-03, EV-01 a EV-04
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos de integridad documental y trazabilidad.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### D.02 — Escala y redondeo

**Respuesta del propietario.** Usar escala oficial. Valores, conversión y redondeo pendientes. Conservar puntos obtenidos y máximos.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (detalle de escala/redondeo pendiente de formalización institucional).

Indique la escala oficial, cómo se convierten los puntos, cuántos decimales se conservan y qué hacer si el resultado queda exactamente entre dos valores.

- **Recomendación técnica.** Sumar los puntos y aplicar la conversión y el redondeo al final según la política aprobada. Solicitar ejemplos de comprobación a la institución.
- **Responsable de aprobar.** Dirección académica o autoridad responsable de calificaciones.
- **Si sigue pendiente o se rechaza.** Sin una regla aplicable solo se muestran puntos provisionales. La confirmación oficial queda bloqueada.
- **Definición del proyecto.** Laravel será la autoridad para calcular y registrar las calificaciones oficiales. Se utilizará la escala de evaluación institucional. Los detalles operativos de conversión y redondeo deben documentarse formalmente cuando se aprueben.
- **Estado del proyecto.** Definida (responsable del proyecto; detalle de conversión/redondeo pendiente de formalización institucional).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No se asume una fórmula de redondeo no aprobada.
- **Referencia de trazabilidad.** D-06 · EA-04, EV-05
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, requisitos de evaluación y reglas de cálculo.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### D.03 — Confirmación y publicación ordinarias

**Respuesta del propietario.** Solo el docente responsable confirma y publica ordinariamente.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

Identifique qué docentes quedan habilitados para confirmar y publicar sus propias evaluaciones y cómo se acredita su asignación.

- **Recomendación técnica.** Mantener la autonomía del profesor autorizado. Confirmar fija la nota oficial tras revisar el conjunto. Publicar la hace visible a sus destinatarios. El flujo ordinario carece de aprobación administrativa obligatoria.
- **Responsable de aprobar.** Dirección académica o responsable designado de asignaciones.
- **Si sigue pendiente o se rechaza.** Un docente sin autorización aplicable no puede confirmar ni publicar.
- **Definición del proyecto.** El docente responsable confirma y publica ordinariamente sus evaluaciones dentro de su ámbito autorizado. La confirmación/publicación de calificaciones oficiales queda sujeta a permisos y reglas aplicables.
- **Estado del proyecto.** Definida (responsable del proyecto).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No crea cuentas ni asigna permisos por este registro.
- **Referencia de trazabilidad.** D-06 · CV-04 a CV-07, DA-04
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, requisitos de evaluación y reglas de cálculo.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### D.04 — Destinatarios de resultados

**Respuesta del propietario.** Solo el docente responsable consulta en exam-omr. Sin portal para estudiantes o familias. Transcripción manual de notas.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Qué perfiles pueden ver resultados publicados? Indique qué registros y detalles corresponden a cada uno.

- **Recomendación técnica.** Mostrar únicamente los registros publicados que corresponden al ámbito de cada destinatario. Distinguir el acceso del profesor al trabajo en curso.
- **Responsable de aprobar.** Dirección académica y responsable designado de acceso a datos.
- **Si sigue pendiente o se rechaza.** Bloquea la entrega de resultados a destinatarios sin ámbito definido. El profesor conserva sus consultas autorizadas.
- **Definición del proyecto.** El acceso a informes/resultados dependerá de los permisos del usuario. En el alcance documentado, el docente responsable consulta sus resultados en exam-omr; no hay portal para estudiantes/familias ni escritura automática en Cuaderno de Notas. Los informes no sustituyen registros académicos oficiales de Cuaderno de Notas.
- **Estado del proyecto.** Definida (responsable del proyecto).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Las exportaciones quedan fuera del MVP.
- **Referencia de trazabilidad.** D-06, D-08 · EA-05, EV-08
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de resultados e informes.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### D.05 — Corrección puntual de una nota publicada

**Respuesta del propietario.** El docente responsable puede cambiar el valor, por ejemplo de 60 a 70, mediante una nueva revisión oficial que conserva la identidad de la calificación. Las revisiones siguen consultables con valores anterior y nuevo, responsable, fecha y hora, motivo y estados de confirmación y publicación. Faltan reglas, evidencia, plazos y conciliación tras transcripción. CV-08 y EV-09.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (reglas/plazos institucionales pendientes de detalle).

¿Quién puede corregir una nota publicada, por qué motivos, dentro de qué plazo y con qué evidencia? ¿Cómo se comunica la corrección?

- **Recomendación técnica.** Solicitar la corrección con motivo y evidencia cuando corresponda. Conservar nota anterior, nueva, responsable y fecha. Tramitar la corrección puntual sin reabrir toda la evaluación.
- **Responsable de aprobar.** Dirección académica o autoridad designada del expediente oficial.
- **Si sigue pendiente o se rechaza.** Sin política se puede registrar la solicitud y mantener la nota vigente. La corrección autorizada forma parte del flujo propuesto.
- **Definición del proyecto.** Las correcciones deberán incluir motivo, responsable e historial. Solo existirá una calificación oficial vigente por estudiante y aplicación de la evaluación, conservando las versiones anteriores. La corrección se registra como nueva revisión oficial de la misma calificación.
- **Estado del proyecto.** Definida (responsable del proyecto; reglas/plazos/conciliación institucional pendientes de detalle).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No se autoriza borrado de historial de calificaciones.
- **Referencia de trazabilidad.** D-06 · CV-08, EA-07, EV-09
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, requisitos de evaluación y reglas de cálculo.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### D.06 — Conflictos de hojas y respaldo de notas oficiales

**Respuesta del propietario.** Los conflictos bloquean la operación afectada y no permiten saltar controles. Quedan pendientes autoridades y disposiciones excepcionales.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (autoridades excepcionales institucionales pendientes).

¿Quién puede atribuir una hoja dudosa, decidir entre hojas en conflicto o invalidar el respaldo de una nota oficial? Indique evidencia y cuándo mantener, rectificar o retirar la nota.

- **Recomendación técnica.** Conservar la evidencia y bloquear la operación afectada hasta una resolución autorizada. Mantener la revisión oficial y su historial mientras se resuelve.
- **Responsable de aprobar.** Autoridad de expediente e identidad designada por la institución.
- **Si sigue pendiente o se rechaza.** Puede quedar bloqueada la excepción. Si afecta una evaluación, también se bloquea su confirmación o publicación aplicable.
- **Definición del proyecto.** Los documentos inválidos, duplicados, reemplazados o con inconsistencias no producirán calificaciones oficiales automáticamente. Las excepciones deberán enviarse a revisión y conservar evidencia/historial. Las lecturas ambiguas o conflictos no saltan controles.
- **Estado del proyecto.** Definida (responsable del proyecto; autoridades excepcionales institucionales pendientes).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** La autoridad institucional final para casos excepcionales sobre notas oficiales queda pendiente de designación formal.
- **Referencia de trazabilidad.** D-05 · EX-01 a EX-10, EA-10
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos de integridad documental y trazabilidad.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## E. Captura móvil e informes

### E-01 — Conectividad y equipos móviles

**Respuesta del propietario.** MVP exclusivamente online. La solicitud anterior de modo offline completo queda descartada. Se conserva la recuperación breve y el reintento seguro; condiciones operativas pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Dónde se capturarán hojas, con qué equipos y qué conectividad habrá? ¿Se permiten equipos personales? Indique si es imprescindible trabajar sin conexión.

- **Recomendación técnica.** Operar en línea y recuperar interrupciones breves sin trabajo autónomo sin conexión. Mantener carga web como otra vía cuando haya conectividad y comprobar ambas condiciones en el piloto.
- **Responsable de aprobar.** Responsable institucional de tecnología y responsable de aplicación de exámenes.
- **Si sigue pendiente o se rechaza.** Si el entorno no permite completar el envío, queda pendiente validar el uso móvil en línea y revisar el alcance antes de operar.
- **Definición del proyecto.** La aplicación Flutter funcionará en línea durante el MVP. Permitirá capturar documentos mediante cámara y realizar operaciones docentes autorizadas. No se contempla funcionamiento offline en esta primera versión. Se implementarán reintentos e idempotencia para evitar duplicados ante interrupciones.
- **Estado del proyecto.** Definida para el MVP (responsable del proyecto/técnico).
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Condiciones operativas de dispositivos/conectividad pendientes de validación en campo.
- **Referencia de trazabilidad.** D-07, D-10 · FR-014 a FR-016
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y `specs/001-gestion-examenes-omr/architecture.md`.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### E-02 — Evaluación manual desde Flutter

**Respuesta del propietario.** Puntuaciones manuales individuales en Flutter en línea; rúbricas completas principalmente en web. Laravel valida, guarda y audita.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Basta registrar puntuaciones individuales desde el móvil y resolver rúbricas completas y evaluación consecutiva en el panel web? Indique qué operación móvil resulta indispensable.

- **Recomendación técnica.** Incluir el registro individual en línea. Laravel valida y guarda las puntuaciones. Mantener los flujos completos de evaluación y publicación en web.
- **Responsable de aprobar.** Dirección académica o responsable de evaluación designado.
- **Si sigue pendiente o se rechaza.** Si el registro individual no basta, falta cerrar el alcance móvil. La evaluación manual en web sigue disponible en la propuesta.
- **Definición del proyecto.** Flutter permitirá operaciones docentes autorizadas en línea, incluyendo captura y registro individual según el alcance MVP; flujos complejos pueden resolverse en web. Laravel valida, guarda y audita.
- **Estado del proyecto.** Definida para el MVP (responsable del proyecto/técnico).
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** El detalle fino de qué operaciones quedan en móvil vs web se valida con la implementación del alcance aprobado.
- **Referencia de trazabilidad.** D-07 · RNF-002
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y `specs/001-gestion-examenes-omr/architecture.md`.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### E-03 — Informes mínimos

**Respuesta del propietario.** Informes individuales, por sección, por pregunta y comparación solo entre secciones equivalentes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Qué informes y campos son imprescindibles? Indique si se necesitan resultados individuales, por sección y de varias secciones, distribución, aciertos por pregunta o agregados de grupos pequeños.

- **Recomendación técnica.** Priorizar consulta individual, por sección y conjunta, distribución simple y aciertos objetivos con recuentos explícitos. Mantener separados los casos sin nota.
- **Responsable de aprobar.** Dirección académica y responsable designado de acceso a datos.
- **Si sigue pendiente o se rechaza.** Sin catálogo y permisos no se puede aceptar la visibilidad de informes que requieran esos datos.
- **Definición del proyecto.** Se incluirán informes internos sobre exámenes, evaluaciones, resultados y progreso de corrección. El acceso dependerá de permisos del usuario. Los informes no sustituyen registros académicos oficiales de Cuaderno de Notas.
- **Estado del proyecto.** Definida (responsable del proyecto).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Detalle de permisos/retención de informes sujeto a política institucional.
- **Referencia de trazabilidad.** D-08 · FR-027, INF-01 a INF-08
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de resultados e informes.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### E-04 — Exportación de resultados

**Respuesta del propietario.** Exportaciones de resultados fuera del MVP. Consulta dentro de la aplicación.

**Clasificación de la respuesta.** Definida por el responsable del proyecto.

¿Se debe habilitar la descarga de resultados en el MVP? Si responde que sí, indique formatos, campos, roles, ámbitos y reglas de custodia.

- **Recomendación técnica.** Si se autoriza, ofrecer una descarga tabular con los filtros y permisos del panel y registro de la operación. Conservar la consulta en el panel cuando se difiera la descarga.
- **Responsable de aprobar.** Dirección académica y responsable designado de custodia de datos.
- **Si sigue pendiente o se rechaza.** La exportación queda bloqueada sin autorización. El informe en pantalla conserva su utilidad.
- **Definición del proyecto.** Exportaciones de resultados fuera del MVP. La consulta de resultados e informes se realiza dentro de la aplicación según permisos.
- **Estado del proyecto.** Definida (responsable del proyecto).
- **Responsable del registro.** Jheinel Brown, responsable del proyecto exam-omr.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Una exportación futura requiere decisión y controles de custodia/autorización.
- **Referencia de trazabilidad.** D-08 · INF-09, SC-007
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md` y requisitos funcionales de resultados e informes.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## F. Piloto técnico

### F-01 · Papel, equipos y condiciones

**Respuesta del propietario.** Probar Letter y A4 con Android, escáneres y carga web de PDF e imágenes. Los formatos no están certificados.

**Clasificación de la respuesta.** Pendiente de definición técnica

¿Qué impresoras, cámaras o escáneres y qué lugares de captura representan el uso real? ¿Qué documentos autoriza a usar y qué restricciones de papel tiene?

- **Recomendación técnica.** Probar Letter y A4 con esos equipos y con capturas normales y difíciles. Elegir los formatos de uso después de medir.
- **Responsable de aprobar.** Responsable institucional de aplicación de exámenes, con apoyo técnico.
- **Si sigue pendiente o se rechaza.** Sin acceso a equipos y documentos representativos no se puede validar el formato ni la captura para el uso real.
- **Definición del proyecto.** Se utilizará plantilla controlada/versionada y se probarán Letter y A4 con registro del perfil en uso. El papel/perfil definitivo queda pendiente de validación por pruebas.
- **Estado del proyecto.** Definida como estrategia (responsable técnico; validación por pruebas pendiente).
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No aprueba operación real con estudiantes hasta completar pruebas/piloto.
- **Referencia de trazabilidad.** D-04, D-07, D-10 · SC-008
- **Evidencia.** `specs/001-gestion-examenes-omr/architecture.md`, `specs/001-gestion-examenes-omr/spec.md` y requisitos de validación OMR.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### F-02 · Calidad de lectura y atribución

**Respuesta del propietario.** Rechazar captura técnicamente inutilizable y pedir recaptura. Conservar y revisar incertidumbre académica. Umbrales pendientes de piloto.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién determinará qué errores y volumen de revisión humana son aceptables a partir de los resultados? Indique condiciones que excluyan una imagen o dispositivo del uso autorizado.

- **Recomendación técnica.** Medir por separado marcas y blancos mal interpretados, asignaciones a estudiante o versión incorrectos y derivaciones a revisión. Proponer umbrales solo después de probar con hojas autorizadas.
- **Responsable de aprobar.** Responsable institucional del piloto y dirección académica.
- **Si sigue pendiente o se rechaza.** Sin resultados aceptados no se habilita el reconocimiento para calificaciones reales. Las lecturas inciertas siguen bloqueadas.
- **Definición del proyecto.** El sistema verificará calidad y legibilidad antes de aceptar resultados del reconocimiento. Las lecturas ambiguas se enviarán a revisión humana y nunca se convertirán automáticamente en calificaciones oficiales. Los umbrales de aceptación, tolerancias y criterios de calidad se definirán y validarán mediante pruebas antes de producción.
- **Estado del proyecto.** Definida conceptualmente (responsable técnico; umbrales/métricas pendientes de validación).
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Priorizar seguridad y trazabilidad sobre automatización de casos ambiguos.
- **Referencia de trazabilidad.** D-04, D-10 · OM-01 a OM-11, SC-008
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y requisitos de validación OMR.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### F-03 — Interrupciones, custodia y entorno

**Respuesta del propietario.** Faltan condiciones de custodia, alojamiento y recuperación. La copia protegida solo recupera un envío iniciado en línea y se elimina al confirmar, cancelar o vencer, sin eliminar evidencia de Laravel. Quedan pendientes técnicos: duración máxima, protección y claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. El piloto debe verificar preservación, reintentos e idempotencia. D-07, RNF-001 y RNF-003.

**Clasificación de la respuesta.** Definida por el responsable técnico (infraestructura/custodia operativa pendiente de aprobación institucional).

¿Qué interrupciones debe tolerar el colegio? Indique cuánto tiempo deben conservarse originales y evidencias y qué restricciones de alojamiento, ubicación, acceso o presupuesto se aplican.

- **Recomendación técnica.** Probar reenvíos sin duplicados, lotes parciales y restauración de documentos y notas. Medir lo recuperado y el tiempo empleado antes de proponer objetivos de recuperación.
- **Responsable de aprobar.** Responsable institucional de tecnología y custodia de datos.
- **Si sigue pendiente o se rechaza.** Sin política de custodia y una recuperación demostrada queda pendiente autorizar el uso con expedientes reales.
- **Definición del proyecto.** Operación en línea con reintentos/idempotencia; no se contempla offline. Se conservarán originales e historial de procesamiento; copias temporales protegidas solo para recuperar envíos iniciados en línea y se eliminan al confirmar/cancelar/vencer sin borrar evidencia en Laravel. La infraestructura mínima y custodia operativa institucional quedan pendientes de aprobación formal.
- **Estado del proyecto.** Definida (responsable técnico; infraestructura/custodia institucional pendiente).
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** No autoriza cambios de infraestructura ni despliegue productivo por sí solo.
- **Referencia de trazabilidad.** D-01, D-05, D-07, D-09, D-10 · SC-002, SC-008, SC-009
- **Evidencia.** `specs/001-gestion-examenes-omr/architecture.md` y constitución del proyecto.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

### F-04 — Responsable y aceptación del piloto

**Respuesta del propietario.** Tecnología acepta técnicamente el piloto. La institución conserva aprobación académica y operativa.

**Clasificación de la respuesta.** Definida por el responsable del proyecto (aceptación formal de uso real pendiente de evidencias del piloto).

¿Quién aprueba que los equipos, las condiciones y los resultados del piloto permiten operar? Indique qué evidencia exigirá, cuándo se revisará y cómo se registrarán las condiciones de uso.

- **Recomendación técnica.** El equipo entrega muestras anotadas, mediciones y pruebas de recuperación y concurrencia. El responsable designado acepta las condiciones de uso o pide ajustes. Registrar por separado el resultado del piloto.
- **Responsable de aprobar.** Dirección institucional para designar a la persona. Responsable designado para aceptar resultados.
- **Si sigue pendiente o se rechaza.** Sin responsable y aceptación documentada, el piloto no habilita el uso real. La revisión del alcance puede continuar.
- **Definición del proyecto.** La aceptación técnica y la aceptación de uso real se registrarán por separado. La aceptación de uso real dependerá de evidencia de pruebas/piloto y de las validaciones pendientes (D-04/D-10 y condiciones operativas).
- **Estado del proyecto.** Estrategia definida; aceptación formal pendiente de evidencia del piloto.
- **Responsable del registro.** Jheinel Brown, responsable técnico del proyecto.
- **Fecha de registro.** 15/12/2026.
- **Observaciones del proyecto.** Esta respuesta no constituye acta de aceptación técnica ni autorización de uso real.
- **Referencia de trazabilidad.** D-04, D-07, D-09, D-10 · SC-008, SC-009
- **Evidencia.** `specs/001-gestion-examenes-omr/spec.md`, `specs/001-gestion-examenes-omr/architecture.md` y requisitos de validación OMR.

- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________

## Registro de cierre

- **Funciones que se acuerda diferir.** ______________________________________
- **Excepciones que seguirán bloqueadas hasta contar con una política aprobada.** ______________________________________
- **Responsable de consolidar las respuestas.** ______________________________________
- **Fecha de revisión.** __________________
- **Acuerdos pendientes y fecha de la siguiente revisión.** ______________________________________
- **Resultado de la revisión del alcance.** Pendiente
- **Resultado de aceptación del piloto.** Pendiente
- **Observaciones generales.** ______________________________________
