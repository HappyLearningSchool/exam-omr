# Revisión y aprobación institucional de exam-omr

**Estado del documento** — Pendiente de respuesta institucional\
**Preparado el** — 2026-12-01

## Objetivo y alcance

Registrar las respuestas de la institución sobre la primera versión operativa (MVP). El sistema permite preparar exámenes en papel, generar cuadernillos y hojas personalizadas con QR, digitalizar las respuestas, reconocer marcas (OMR), aplicar evaluación automática, manual o mixta y publicar notas con historial.

La propuesta incluye un padrón mínimo consultado en Cuaderno de Notas en solo lectura mediante Laravel, banco personal e institucional, una variante fija por versión, captura móvil en línea y carga web, reposición ordinaria, corrección puntual autorizada e informes básicos. La gestión académica completa en exam-omr y la escritura automática de notas en Cuaderno de Notas quedan fuera del MVP. El docente transcribe las notas manualmente. El profesor autorizado conserva la confirmación y publicación ordinarias de sus evaluaciones.

Fuentes de revisión. [Especificación en borrador](spec.md) · [Decisiones D-01 a D-10](decisiones-pendientes.md) · [Cierre funcional del MVP](cierre-mvp.md) · [Lista de calidad](checklists/requirements.md) · [Constitución v1.0.0](../../.specify/memory/constitution.md)

## Cómo responder

Complete cada ficha con una decisión concreta. Puede aceptar la recomendación, indicar una alternativa o pedir revisión. Use uno de estos estados: **Pendiente**, **Aprobada**, **Rechazada** o **Requiere revisión**. El estado inicial de todas las fichas es **Pendiente**. Indique nombre y cargo de la persona que decide. Registre la fecha de aprobación cuando corresponda y las condiciones u observaciones. Los cargos de referencia deben confirmarse en la institución. Las claves de ficha sirven para responder y son independientes de las referencias al registro técnico.

Las respuestas pueden indicar los nombres de políticas o documentos internos. Evite incluir aquí listados de estudiantes, notas individuales o capturas de evaluaciones.

Las respuestas del propietario se registran en cada ficha como dirección del producto. Los campos de respuesta, estado, responsable y fecha de aprobación institucional siguen pendientes. Las preguntas y recomendaciones del formulario original se conservan como antecedente: cuando difieran, la respuesta del propietario documenta la dirección vigente del producto.

## Prioridades para la revisión

| Momento | Qué debe resolverse |
|---|---|
| Flujo ordinario | Fuente e identidad del padrón, asignaciones y permisos del banco, variante fija y cotejo, reglas de participación, escala, docentes autorizados, destinatarios y corrección puntual. Confirmar alcance móvil e informes mínimos. |
| Uso real después del piloto | Equipos, formatos de papel, conectividad, precisión y calidad aceptables, recuperación, custodia y persona responsable de aceptar los resultados. Esta aceptación se registra por separado de la aprobación funcional. |
| Puede diferirse o quedar bloqueado por caso | Exportación de resultados, fuera del MVP, avisos externos, reapertura excepcional, trabajo autónomo sin conexión, descartado del MVP, analítica avanzada y variantes múltiples si basta una variante fija. Las excepciones de identidad y vigencia pueden permanecer bloqueadas hasta contar con evidencia y autoridad. |

## A. Datos e identidad académica

### A-01 · Fuente del padrón

**Respuesta del propietario.** Cuaderno de Notas desde el MVP, mediante lectura mediada por Laravel. Sustituye el aplazamiento de DA-02. Contrato, permiso y contingencia pendientes.

**Clasificación de la respuesta.** Requiere revisión

¿Qué archivo y qué área pueden certificar la lista de estudiantes, docentes, cursos, secciones y asignaciones? Indique origen, fecha de corte y frecuencia de actualización.

- **Recomendación técnica.** Cargar manualmente un CSV o XLSX certificado. Preferir una exportación autorizada. Si no existe, usar un archivo verificado por la institución.
- **Responsable de aprobar.** Dirección o responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea la importación con datos reales y la emisión de hojas a participantes elegibles.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-01 · FR-028

### A-02 · Identificadores y duplicados

**Respuesta del propietario.** Usar IDs externos académicos, con matrícula auxiliar. Verificar estabilidad, unicidad y reutilización. Mantener IDs de exam-omr e historial.

**Clasificación de la respuesta.** Pendiente de definición técnica

¿Qué códigos identifican de forma estable a cada estudiante, docente, curso y sección? ¿Quién verifica un duplicado o un código reutilizado?

- **Recomendación técnica.** Si no hay claves estables, verificar el alta y usar identificadores internos en las cargas posteriores. Un código en conflicto queda en revisión. Un traslado conserva la sección histórica de las hojas y notas emitidas.
- **Responsable de aprobar.** Responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea la atribución de los registros afectados. La coincidencia de nombre no resuelve la identidad.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-01, D-05 · FR-028, EX-08

### A-03 · Preparación, importación y corrección

**Respuesta del propietario.** La administración académica queda en Cuaderno de Notas. El profesor transcribe las notas. Falta designar responsables de acceso, corrección y contingencia.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién prepara, importa, confirma y corrige el padrón? Indique si una persona puede ejercer varias funciones, qué cambios se permiten y quién accede a los archivos originales.

- **Recomendación técnica.** Mostrar los cambios antes de aplicarlos, registrar quién los confirma y conservar el historial de correcciones. Una fila omitida no desactiva un registro.
- **Responsable de aprobar.** Dirección o responsable designado de registros académicos.
- **Si sigue pendiente o se rechaza.** Bloquea una importación o corrección sin responsable autorizado.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-01 · FR-008, FR-028

## B. Banco de preguntas y permisos

### B-01 · Administración del banco compartido

**Respuesta del propietario.** Docentes autorizados comparten sin administrador central ordinario. Pueden descargar su PDF. Tecnología puede asistir en la impresión.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Quién administra las colecciones y la clasificación por asignatura, curso, unidad y tema? ¿Publicar en el banco exige revisión de otra persona?

- **Recomendación técnica.** Conservar el banco personal privado y nombrar a responsables de las colecciones compartidas. Usar el proceso de publicación que apruebe la institución.
- **Responsable de aprobar.** Dirección académica o responsable designado del banco.
- **Si sigue pendiente o se rechaza.** Bloquea el uso compartido de contenido que carezca de un ámbito o responsable autorizado.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-02 · FR-001, FR-002

### B-02 · Permisos por acción

**Respuesta del propietario.** Consultar, reutilizar, editar y publicar según permisos. Retirada, archivo y administración siguen pendientes.

**Clasificación de la respuesta.** Parcialmente definida

Indique qué roles pueden consultar, reutilizar, editar, compartir o publicar, retirar y archivar preguntas y colecciones. Indique a qué asignaturas, cursos o grupos se aplica cada permiso.

- **Recomendación técnica.** Asignar permisos por acción. Poder consultar una pregunta no da permiso para editarla o reutilizarla. Revisar también el acceso a los adjuntos y a cada pregunta de una colección.
- **Responsable de aprobar.** Dirección académica o responsable designado de permisos.
- **Si sigue pendiente o se rechaza.** Las acciones sin permiso expreso quedan bloqueadas. La falta de una matriz mínima impide habilitar el banco compartido propuesto.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-02 · BP-02 a BP-04

### B-03 · Custodia cuando un docente se desvincula

**Respuesta del propietario.** El contenido compartido permanece con autoría, versiones e historial. Se revoca el acceso al salir. Custodia y retención pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Quién custodia las preguntas, colecciones y archivos compartidos cuando el docente pierde acceso? Indique quién puede conservarlos, retirarlos o administrarlos y durante cuánto tiempo.

- **Recomendación técnica.** Revocar accesos, preservar autoría y versiones, mantener privado el contenido personal y asignar un responsable para el contenido compartido. Los exámenes existentes conservan la copia de la pregunta que usaron.
- **Responsable de aprobar.** Dirección académica y responsable designado de custodia.
- **Si sigue pendiente o se rechaza.** Un recurso sin custodio queda sin administración autorizada. Esto no altera exámenes ya emitidos.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-02 · BP-05, FR-009

## C. Exámenes y hojas de respuestas

### C-01 · Una variante fija por versión

**Respuesta del propietario.** Una versión fija por emisión, sin múltiples variantes ni aleatorización. Cambios posteriores, cupos y duración pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Basta un orden fijo de preguntas y opciones en cada versión? Indique si fecha o duración tienen efectos académicos, si acepta los cupos propuestos por dificultad y qué cambios se permiten tras emitir.

- **Recomendación técnica.** Usar una variante fija, mostrar y validar los cupos antes de seleccionar y conservar lo emitido. Si cambia contenido, orden o clave, generar otra versión y evitar cambios automáticos en hojas ya entregadas.
- **Responsable de aprobar.** Dirección académica o responsable de evaluaciones designado.
- **Si sigue pendiente o se rechaza.** Si una variante fija no basta o las reglas de cambio quedan abiertas, el alcance de emisión todavía requiere revisión.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-03 · EVX-01, EVX-02, EVX-04 a EVX-07

### C-02 · Cotejo de cuadernillo y hoja

**Respuesta del propietario.** El docente responsable coteja el material. Tecnología puede ayudar sin facultad académica.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Quién comprueba antes de entregar que la versión y la variante impresas del cuadernillo coinciden con la hoja? ¿Qué debe hacer si difieren?

- **Recomendación técnica.** Cotejar las referencias visibles en el punto de entrega y separar el material incompatible. El QR identifica la hoja, pero no comprueba qué cuadernillo recibió el estudiante.
- **Responsable de aprobar.** Responsable institucional de aplicación de exámenes.
- **Si sigue pendiente o se rechaza.** Sin un procedimiento, puede entregarse una hoja válida con un cuadernillo incorrecto. Es una condición del uso real.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-03, D-04 · EVX-06, EVX-10

### C-03 · Reimpresión y reposición

**Respuesta del propietario.** Solo el docente responsable autoriza la reposición ordinaria. Nuevo QR e invalidación atómica del original. Impresión asistida y casos oficiales pendientes.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién puede reimprimir una hoja vigente o reemplazarla antes de oficializar? Indique motivos, registro mínimo y quién autoriza excepciones.

- **Recomendación técnica.** Reimprimir conserva la hoja y el QR. Reponer emite un QR nuevo, invalida el original cuando corresponde y registra el motivo. Una solicitud que afecta una nota oficial sigue D-06 y D-05.
- **Responsable de aprobar.** Dirección académica o responsable de evaluaciones designado.
- **Si sigue pendiente o se rechaza.** Sin facultad aplicable se bloquea la reposición afectada. Una hoja invalidada no sirve para una nueva calificación oficial.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-03, D-05 · EVX-08, EX-02 a EX-04

## D. Evaluación y expediente oficial

### D.01 · Ausencias, exclusiones e inválidas

**Respuesta del propietario.** El docente registra ausencia o exclusión explícitamente. Falta de hoja no genera cero. Inválidas y ambiguas van a revisión sin puntuar mientras estén pendientes.

**Clasificación de la respuesta.** Parcialmente definida

¿Cómo se justifica una ausencia, una recuperación o una exclusión? ¿Quién decide esos casos y cómo se puntúan las respuestas inválidas identificadas y los blancos en preguntas manuales?

- **Recomendación técnica.** Registrar cada situación y su motivo. Una hoja faltante no acredita ausencia, un pendiente no equivale a cero y una lectura dudosa va a revisión. Aplicar únicamente la regla académica aprobada.
- **Responsable de aprobar.** Dirección académica o autoridad delegada para evaluación.
- **Si sigue pendiente o se rechaza.** Bloquea confirmar cuando el conjunto contiene casos sin regla o resolución aplicable.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-05, D-06 · EA-01 a EA-03, EV-01 a EV-04

### D.02 · Escala y redondeo

**Respuesta del propietario.** Usar escala oficial. Valores, conversión y redondeo pendientes. Conservar puntos obtenidos y máximos.

**Clasificación de la respuesta.** Pendiente de validación institucional

Indique la escala oficial, cómo se convierten los puntos, cuántos decimales se conservan y qué hacer si el resultado queda exactamente entre dos valores.

- **Recomendación técnica.** Sumar los puntos y aplicar la conversión y el redondeo al final según la política aprobada. Solicitar ejemplos de comprobación a la institución.
- **Responsable de aprobar.** Dirección académica o autoridad responsable de calificaciones.
- **Si sigue pendiente o se rechaza.** Sin una regla aplicable solo se muestran puntos provisionales. La confirmación oficial queda bloqueada.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-06 · EA-04, EV-05

### D.03 · Confirmación y publicación ordinarias

**Respuesta del propietario.** Solo el docente responsable confirma y publica ordinariamente.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

Identifique qué docentes quedan habilitados para confirmar y publicar sus propias evaluaciones y cómo se acredita su asignación.

- **Recomendación técnica.** Mantener la autonomía del profesor autorizado. Confirmar fija la nota oficial tras revisar el conjunto. Publicar la hace visible a sus destinatarios. El flujo ordinario carece de aprobación administrativa obligatoria.
- **Responsable de aprobar.** Dirección académica o responsable designado de asignaciones.
- **Si sigue pendiente o se rechaza.** Un docente sin autorización aplicable no puede confirmar ni publicar.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-06 · CV-04 a CV-07, DA-04

### D.04 · Destinatarios de resultados

**Respuesta del propietario.** Solo el docente responsable consulta en exam-omr. Sin portal para estudiantes o familias. Transcripción manual de notas.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Qué perfiles pueden ver resultados publicados? Indique qué registros y detalles corresponden a cada uno.

- **Recomendación técnica.** Mostrar únicamente los registros publicados que corresponden al ámbito de cada destinatario. Distinguir el acceso del profesor al trabajo en curso.
- **Responsable de aprobar.** Dirección académica y responsable designado de acceso a datos.
- **Si sigue pendiente o se rechaza.** Bloquea la entrega de resultados a destinatarios sin ámbito definido. El profesor conserva sus consultas autorizadas.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-06, D-08 · EA-05, EV-08

### D.05 · Corrección puntual de una nota publicada

**Respuesta del propietario.** El docente responsable puede cambiar el valor, por ejemplo de 60 a 70, mediante una nueva revisión oficial que conserva la identidad de la calificación. Las revisiones siguen consultables con valores anterior y nuevo, responsable, fecha y hora, motivo y estados de confirmación y publicación. Faltan reglas, evidencia, plazos y conciliación tras transcripción. CV-08 y EV-09.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién puede corregir una nota publicada, por qué motivos, dentro de qué plazo y con qué evidencia? ¿Cómo se comunica la corrección?

- **Recomendación técnica.** Solicitar la corrección con motivo y evidencia cuando corresponda. Conservar nota anterior, nueva, responsable y fecha. Tramitar la corrección puntual sin reabrir toda la evaluación.
- **Responsable de aprobar.** Dirección académica o autoridad designada del expediente oficial.
- **Si sigue pendiente o se rechaza.** Sin política se puede registrar la solicitud y mantener la nota vigente. La corrección autorizada forma parte del flujo propuesto.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-06 · CV-08, EA-07, EV-09

### D.06 · Conflictos de hojas y respaldo de notas oficiales

**Respuesta del propietario.** Los conflictos bloquean la operación afectada y no permiten saltar controles. Quedan pendientes autoridades y disposiciones excepcionales.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién puede atribuir una hoja dudosa, decidir entre hojas en conflicto o invalidar el respaldo de una nota oficial? Indique evidencia y cuándo mantener, rectificar o retirar la nota.

- **Recomendación técnica.** Conservar la evidencia y bloquear la operación afectada hasta una resolución autorizada. Mantener la revisión oficial y su historial mientras se resuelve.
- **Responsable de aprobar.** Autoridad de expediente e identidad designada por la institución.
- **Si sigue pendiente o se rechaza.** Puede quedar bloqueada la excepción. Si afecta una evaluación, también se bloquea su confirmación o publicación aplicable.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-05 · EX-01 a EX-10, EA-10

## E. Captura móvil e informes

### E-01 · Conectividad y equipos móviles

**Respuesta del propietario.** MVP exclusivamente online. La solicitud anterior de modo offline completo queda descartada. Se conserva la recuperación breve y el reintento seguro; condiciones operativas pendientes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Dónde se capturarán hojas, con qué equipos y qué conectividad habrá? ¿Se permiten equipos personales? Indique si es imprescindible trabajar sin conexión.

- **Recomendación técnica.** Operar en línea y recuperar interrupciones breves sin trabajo autónomo sin conexión. Mantener carga web como otra vía cuando haya conectividad y comprobar ambas condiciones en el piloto.
- **Responsable de aprobar.** Responsable institucional de tecnología y responsable de aplicación de exámenes.
- **Si sigue pendiente o se rechaza.** Si el entorno no permite completar el envío, queda pendiente validar el uso móvil en línea y revisar el alcance antes de operar.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-07, D-10 · FR-014 a FR-016

### E-02 · Evaluación manual desde Flutter

**Respuesta del propietario.** Puntuaciones manuales individuales en Flutter en línea; rúbricas completas principalmente en web. Laravel valida, guarda y audita.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Basta registrar puntuaciones individuales desde el móvil y resolver rúbricas completas y evaluación consecutiva en el panel web? Indique qué operación móvil resulta indispensable.

- **Recomendación técnica.** Incluir el registro individual en línea. Laravel valida y guarda las puntuaciones. Mantener los flujos completos de evaluación y publicación en web.
- **Responsable de aprobar.** Dirección académica o responsable de evaluación designado.
- **Si sigue pendiente o se rechaza.** Si el registro individual no basta, falta cerrar el alcance móvil. La evaluación manual en web sigue disponible en la propuesta.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-07 · RNF-002

### E-03 · Informes mínimos

**Respuesta del propietario.** Informes individuales, por sección, por pregunta y comparación solo entre secciones equivalentes.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Qué informes y campos son imprescindibles? Indique si se necesitan resultados individuales, por sección y de varias secciones, distribución, aciertos por pregunta o agregados de grupos pequeños.

- **Recomendación técnica.** Priorizar consulta individual, por sección y conjunta, distribución simple y aciertos objetivos con recuentos explícitos. Mantener separados los casos sin nota.
- **Responsable de aprobar.** Dirección académica y responsable designado de acceso a datos.
- **Si sigue pendiente o se rechaza.** Sin catálogo y permisos no se puede aceptar la visibilidad de informes que requieran esos datos.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-08 · FR-027, INF-01 a INF-08

### E-04 · Exportación de resultados

**Respuesta del propietario.** Exportaciones de resultados fuera del MVP. Consulta dentro de la aplicación.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Se debe habilitar la descarga de resultados en el MVP? Si responde que sí, indique formatos, campos, roles, ámbitos y reglas de custodia.

- **Recomendación técnica.** Si se autoriza, ofrecer una descarga tabular con los filtros y permisos del panel y registro de la operación. Conservar la consulta en el panel cuando se difiera la descarga.
- **Responsable de aprobar.** Dirección académica y responsable designado de custodia de datos.
- **Si sigue pendiente o se rechaza.** La exportación queda bloqueada sin autorización. El informe en pantalla conserva su utilidad.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-08 · INF-09, SC-007

## F. Piloto técnico

### F-01 · Papel, equipos y condiciones

**Respuesta del propietario.** Probar Letter y A4 con Android, escáneres y carga web de PDF e imágenes. Los formatos no están certificados.

**Clasificación de la respuesta.** Pendiente de definición técnica

¿Qué impresoras, cámaras o escáneres y qué lugares de captura representan el uso real? ¿Qué documentos autoriza a usar y qué restricciones de papel tiene?

- **Recomendación técnica.** Probar Letter y A4 con esos equipos y con capturas normales y difíciles. Elegir los formatos de uso después de medir.
- **Responsable de aprobar.** Responsable institucional de aplicación de exámenes, con apoyo técnico.
- **Si sigue pendiente o se rechaza.** Sin acceso a equipos y documentos representativos no se puede validar el formato ni la captura para el uso real.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-04, D-07, D-10 · SC-008

### F-02 · Calidad de lectura y atribución

**Respuesta del propietario.** Rechazar captura técnicamente inutilizable y pedir recaptura. Conservar y revisar incertidumbre académica. Umbrales pendientes de piloto.

**Clasificación de la respuesta.** Parcialmente definida

¿Quién determinará qué errores y volumen de revisión humana son aceptables a partir de los resultados? Indique condiciones que excluyan una imagen o dispositivo del uso autorizado.

- **Recomendación técnica.** Medir por separado marcas y blancos mal interpretados, asignaciones a estudiante o versión incorrectos y derivaciones a revisión. Proponer umbrales solo después de probar con hojas autorizadas.
- **Responsable de aprobar.** Responsable institucional del piloto y dirección académica.
- **Si sigue pendiente o se rechaza.** Sin resultados aceptados no se habilita el reconocimiento para calificaciones reales. Las lecturas inciertas siguen bloqueadas.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-04, D-10 · OM-01 a OM-11, SC-008

### F-03 · Interrupciones, custodia y entorno

**Respuesta del propietario.** Faltan condiciones de custodia, alojamiento y recuperación. La copia protegida solo recupera un envío iniciado en línea y se elimina al confirmar, cancelar o vencer, sin eliminar evidencia de Laravel. Quedan pendientes técnicos: duración máxima, protección y claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. El piloto debe verificar preservación, reintentos e idempotencia. D-07, RNF-001 y RNF-003.

**Clasificación de la respuesta.** Pendiente

¿Qué interrupciones debe tolerar el colegio? Indique cuánto tiempo deben conservarse originales y evidencias y qué restricciones de alojamiento, ubicación, acceso o presupuesto se aplican.

- **Recomendación técnica.** Probar reenvíos sin duplicados, lotes parciales y restauración de documentos y notas. Medir lo recuperado y el tiempo empleado antes de proponer objetivos de recuperación.
- **Responsable de aprobar.** Responsable institucional de tecnología y custodia de datos.
- **Si sigue pendiente o se rechaza.** Sin política de custodia y una recuperación demostrada queda pendiente autorizar el uso con expedientes reales.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-01, D-05, D-07, D-09, D-10 · SC-002, SC-008, SC-009

### F-04 · Responsable y aceptación del piloto

**Respuesta del propietario.** Tecnología acepta técnicamente el piloto. La institución conserva aprobación académica y operativa.

**Clasificación de la respuesta.** Definida por el responsable del proyecto

¿Quién aprueba que los equipos, las condiciones y los resultados del piloto permiten operar? Indique qué evidencia exigirá, cuándo se revisará y cómo se registrarán las condiciones de uso.

- **Recomendación técnica.** El equipo entrega muestras anotadas, mediciones y pruebas de recuperación y concurrencia. El responsable designado acepta las condiciones de uso o pide ajustes. Registrar por separado el resultado del piloto.
- **Responsable de aprobar.** Dirección institucional para designar a la persona. Responsable designado para aceptar resultados.
- **Si sigue pendiente o se rechaza.** Sin responsable y aceptación documentada, el piloto no habilita el uso real. La revisión del alcance puede continuar.
- **Respuesta institucional.** ______________________________________
- **Estado.** Pendiente
- **Nombre y cargo.** ______________________________________
- **Fecha de aprobación, si aplica.** __________________
- **Observaciones o condiciones.** ______________________________________
- **Referencia de trazabilidad.** D-04, D-09, D-10 · SC-008, SC-009

## Registro de cierre

- **Funciones que se acuerda diferir.** ______________________________________
- **Excepciones que seguirán bloqueadas hasta contar con una política aprobada.** ______________________________________
- **Responsable de consolidar las respuestas.** ______________________________________
- **Fecha de revisión.** __________________
- **Acuerdos pendientes y fecha de la siguiente revisión.** ______________________________________
- **Resultado de la revisión del alcance.** Pendiente
- **Resultado de aceptación del piloto.** Pendiente
- **Observaciones generales.** ______________________________________
