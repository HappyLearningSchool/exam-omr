# Cierre funcional del MVP de exam-omr

**Fecha de revisión:** 2026-12-01\
**Actualización:** 2026-12-15. DP-09 redefine el alcance inicial: el examen se crea directamente y el banco privado se alimenta solo con «Guardar en mi banco». La compartición institucional descrita por DP-05 queda fuera del alcance inicial y se registra como resolución A-06. El contenido anterior se conserva como antecedente. \
**Estado:** Especificación completa aprobada institucionalmente (GOV-01, 2026-12-15; Federico Esteve, Encargado de TI; evidencia: confirmación comunicada). A-06 y D-01 a D-10 quedaron registradas por Jheinel Brown (responsable del proyecto/técnico según decisión, 15/12/2026) con evidencia por decisión; el cierre funcional/MVP no queda completamente aprobado porque faltan validaciones/evidencias institucionales o técnicas pendientes indicadas en cada decisión. Ver [GOV-01](../../docs/gov-01-aprobacion-institucional.md).

Este documento reúne las decisiones necesarias para aprobar el perímetro del MVP. Complementa la [especificación](spec.md), el [registro D-01 a D-10](decisiones-pendientes.md) y la [lista de calidad](checklists/requirements.md). La [Constitución v1.0.0](../../.specify/memory/constitution.md) sigue vigente.

## 1. Identidad y fuente académica

El propietario decidió usar Cuaderno de Notas en el MVP, en solo lectura mediada por Laravel. Los IDs externos son referencias académicas sujetas a verificación de estabilidad, unicidad, bajas, fusiones y reutilización. El padrón histórico de cada emisión conserva la asignación, sección, año y participantes. Un traslado o código reutilizado no reatribuye hojas ni notas. La integración no administra el padrón ni escribe calificaciones. El docente transcribe manualmente las definitivas.

Las rutas informadas provienen de un análisis de código y no están verificadas en producción ni probadas por exam-omr. Deben verificarse autenticación, permisos, paginación, filtros, vínculo docente–oferta y matrículas activas. La contingencia sigue pendiente. La alternativa CSV/XLSX queda como antecedente, sin autorización como contingencia. Ver D-01 y FR-028.

## 2. Autoridad y condiciones para notas oficiales

| Operación | Validación obligatoria de Laravel | Decisión institucional pendiente |
|---|---|---|
| Preparar la confirmación | Identificar aplicación, versión emitida, sección histórica, participantes elegibles y revisión a confirmar. Verificar hoja vigente y evidencia suficiente cuando corresponda. Exigir todas las respuestas y rúbricas requeridas, o una disposición de participación autorizada sin nota. | Definir elegibilidad, tratamiento de ausencias y exclusiones, recuperación, inválidas y blancos manuales, y evidencia admisible. |
| Confirmar | Verificar autorización del profesor, revisión vigente, completitud, ausencia de conflictos que afecten al conjunto y regla aplicable. Aplicar la política versionada de escala y redondeo y confirmar el conjunto de forma atómica con su auditoría. Mantener una sola nota oficial vigente por estudiante y aplicación. | Aprobar escala, fórmula, decimales y desempate de redondeo. Definir quién dispone los casos excepcionales sin desplazar la autonomía ordinaria del profesor. |
| Publicar | El docente responsable publica explícitamente la revisión confirmada para su consulta interna. Laravel comprueba conflictos y permisos y registra el evento. La transcripción en Cuaderno de Notas es manual. | Confirmar la política institucional de acceso y conciliación. Solo el docente responsable consulta resultados del MVP por decisión del propietario. |
| Corregir una nota publicada | Verificar permiso, revisión base vigente, motivo y evidencia exigida. Cambiar el valor cuando proceda, por ejemplo de 60 a 70, mediante otra revisión oficial de la misma identidad lógica. El docente autorizado puede consultar las revisiones, valores, responsable, fecha y hora, motivo y estados de confirmación y publicación. La revisión publicada anterior conserva su vigencia hasta publicar el cambio o aplicar una disposición autorizada. | Aprobar responsables, motivos, plazos, evidencia exigible y reglas de comunicación. |
| Resolver excepciones | Conservar original, intento, motivo, evidencia y resolución. El profesor resuelve lecturas dudosas dentro de su ámbito. Los conflictos de identidad o vigencia y las disposiciones que afectan una nota oficial requieren la autoridad aplicable. | Aprobar qué rol puede atribuir hojas, resolver conflictos, invalidar respaldos de notas oficiales o decidir mantener, rectificar o retirar una nota. |

**Bloqueo seguro.** Una hoja faltante no acredita ausencia. Un pendiente no equivale a cero. Una hoja invalidada jamás respalda otra oficialización y su llegada no bloquea por sí sola una reposición válida. Si falta una política, permiso o evidencia, el caso permanece bloqueado. Si puede afectar al conjunto y aún no puede acotarse, se bloquea la confirmación o publicación afectada. Mientras no exista escala aplicable, pueden consultarse puntos provisionales. Una incidencia sobrevenida no borra una nota oficial ni la sustituye por sí sola.

**Trazabilidad:** D-05, D-06, EX-01 a EX-10, EV-01 a EV-12, ID-10, FR-012, FR-018, FR-019 y FR-025 a FR-027.

## 3. Perímetro propuesto del MVP

Las categorías expresan la recomendación de alcance. Las condiciones de una función necesaria pueden bloquear su uso con datos reales y deben cerrarse antes de operar.

| Función | Categoría | Condición o motivo |
|---|---|---|
| Creación directa de exámenes con preguntas nuevas | Incluido y necesario | El docente comienza con asignatura y curso, sin exigir un banco previo. Agrega preguntas nuevas en el editor, fija orden, puntos y reglas, y congela una instantánea por pregunta. FR-007 a FR-009 y FR-030. |
| Banco privado de construcción progresiva | Incluido y necesario, con banco vacío válido | Solo se guarda una pregunta cuando el docente activa individualmente «Guardar en mi banco». Las preguntas guardadas conservan propiedad, clasificación, revisiones e instantáneas; el docente puede buscarlas y filtrarlas sin compartirlas. DP-09, FR-001, FR-003, FR-004, FR-009 y FR-030. |
| Banco compartido, publicación y colecciones | Fuera del alcance inicial; resolución A-06 | DP-05 y las fichas B-01 a B-03 describen la compartición institucional, pero DP-09 la deja fuera del MVP inicial. A-06 difiere su implementación a una posible fase posterior. |
| Una variante fija por versión | Incluido y necesario | Decisión del propietario. Permite emitir y reproducir un mapa único sin aleatorización. D-03, EVX-04 a EVX-07. |
| Cuadernillo, hojas personalizadas, reimpresión y reposición ordinaria | Incluido y necesario | Reimprimir conserva identidad y QR. Reponer antes de oficializar usa otro QR e invalida el anterior según ID-02 e ID-03. FR-010 a FR-012. |
| Padrón de Cuaderno de Notas en solo lectura | Incluido y necesario | Requiere verificar el acceso, identificadores, matrícula activa y asignaciones. Laravel media la integración. La contingencia sigue pendiente. FR-028. |
| Captura Android, puntuación individual móvil y carga web | Incluido y necesario | MVP exclusivamente en línea. Los reintentos recuperan envíos iniciados en línea con copia temporal protegida, consulta de estado cuando corresponda y la misma clave. La copia se elimina al confirmar, cancelar o vencer, sin afectar la evidencia persistida. Sin cola offline. FR-013 a FR-016, RNF-002. |
| Evaluación automática, manual y mixta | Incluido y necesario | Mantener los cinco tipos, rúbricas, crédito parcial y evaluación consecutiva en web. Requiere evidencia elegible y las reglas mínimas de D-05 y D-06. FR-017 a FR-026. |
| Confirmación, publicación y corrección puntual autorizada | Incluido y necesario | Requiere política mínima de destinatarios y corrección. La corrección puntual no exige reapertura. CV-05, CV-06, CV-08, SC-009. |
| Informes internos | Incluido y necesario | Consulta exclusiva del docente responsable. Calificaciones individuales, resultados por sección, estadísticas por pregunta y comparación solo si son equivalentes. FR-027. |
| Atribución excepcional de hojas y disposición sobre notas cuyo respaldo se invalida | Bloqueado hasta aprobación institucional | Detectar, auditar y preservar evidencia forma parte del flujo básico. La resolución exige autoridad y evidencia admisible. D-05, EX-04, EX-05 y EX-09. |
| Exportación de resultados | Diferido | Queda fuera del MVP. Se conserva la consulta en el panel y la descarga del examen para imprimir. INF-09, SC-007. |
| Notificaciones externas | Diferido sin impedir el funcionamiento básico | Conservar eventos de publicación y corrección. Los resultados se consultan en el canal autorizado. Habilitar envíos exige políticas de destinatarios y canal. EA-06, EV-11. |
| Trabajo autónomo sin conexión | Fuera del MVP | Descartado expresamente por el propietario. Una eventual ampliación requiere evaluación propia y no implica compromiso. D-07. |
| Reapertura excepcional | Diferido sin impedir el funcionamiento básico | Mantener el estado cerrado y usar, cuando se autorice, la corrección puntual. EA-08, EV-10. |
| Analítica avanzada, variantes múltiples y aleatorización | Diferido sin impedir el funcionamiento básico | Informes descriptivos y variante fija cubren el circuito propuesto. D-03 y D-08. |
| Gestión académica completa en exam-omr y escritura en Cuaderno de Notas | Fuera del MVP | Cuaderno de Notas conserva el padrón. Las notas definitivas se transcriben manualmente. DP-01. |

**Dependencias comprobadas documentalmente.** El banco no es prerrequisito del examen: es un resultado optativo de su elaboración. La variante fija cubre emisión y OMR sin variantes múltiples. La consulta publicada y su auditoría pueden operar sin exportaciones ni avisos externos. La corrección puntual autorizada conserva el historial sin reabrir. La consulta autorizada de Cuaderno de Notas aporta el padrón. No hay contingencia aprobada. El flujo en línea depende de conectividad real. Si el piloto demuestra que es insuficiente, se revisa D-07 antes de aprobar el alcance operativo.

La propuesta multisección vincula cada aplicación de sección a su oferta. La unidad de confirmación y publicación y la regla de equivalencia siguen pendientes de validación institucional conforme a D-03.

## 4. Recomendaciones del equipo técnico

- **Identidad y permisos.** Cerrar el contrato de consulta y las claves dentro de cada ámbito, detección de duplicados, control de concurrencia y autorización por recurso. La institución valida acceso y roles para la fuente definida por el propietario.
- **Emisión y OMR.** Fijar identidad de hoja, variante, versión de plantilla y mapa pregunta, región y opción. Mantener separados el reconocimiento en Python y la validación, persistencia y calificación en Laravel.
- **Recepción y recuperación.** Conservar originales privados y comprobantes. Usar la outbox propuesta para recuperar el despacho. Distinguir reenvío del mismo intento de reprocesamiento explícito. Laravel aplica los resultados como máximo una vez y conserva la trazabilidad.
- **Expediente e informes.** Fijar la revisión que se confirmó y publicó, proteger transiciones concurrentes, conservar referencias de evidencia, auditar cambios y reproducir el informe según la revisión autorizada. Las decisiones de escala, acceso y retención se aplican conforme a políticas aprobadas.

## 5. Criterios funcionales de aceptación

| Prueba | Resultado que debe quedar demostrado |
|---|---|
| Examen directo y guardado optativo | Un examen se crea con banco vacío; de dos preguntas nuevas, solo la marcada con «Guardar en mi banco» entra al banco privado. La opción está desactivada por defecto, se confirma al guardar y repetirla no duplica la pregunta. Editar o retirar la fuente no altera la instantánea del examen. FR-001, FR-007, FR-009, FR-030, BP-01, BP-08 y BP-10. |
| Consulta académica y cambio de sección | Verificar matrícula activa, permiso y referencias. Repetir consulta o emisión no duplica participantes. Un traslado o código reutilizado no cambia hojas ni notas históricas. FR-028, EX-08 y SC-009. |
| Emisión y reposición | Dos secciones asignadas del mismo curso reciben hojas vinculadas a la versión y variante correctas. Reimprimir conserva identidad. Una reposición válida tiene otro QR y el original tardío queda excluido sin bloquearla. FR-008, FR-010, FR-012, EVX-03 a EVX-10. |
| Evaluación y confirmación | Resolver una evaluación mixta con rúbricas completas y evidencia elegible. Rechazar revisión obsoleta, hoja invalidada, conflicto activo, pregunta pendiente o disposición sin aprobar. Dos confirmaciones concurrentes dejan un solo resultado oficial por estudiante y aplicación. EV-03 a EV-07, EV-12, ID-10, SC-009. |
| Publicación y corrección | El profesor autorizado publica su revisión confirmada. Un destinatario fuera de ámbito no accede. La corrección autorizada conserva la revisión previa y solo actualiza la vista publicada cuando corresponde. EV-08, EV-09, INF-09, INF-10. |
| Funciones diferidas y fallos | Sin avisos se conserva el evento. Sin exportación se mantiene la consulta. Sin política excepcional se bloquea reabrir o atribuir una hoja por suposición. Una caída de OMR no elimina la recepción ni crea notas. ID-09, EV-10, EV-11, SC-006 a SC-009. |

## 6. Validación documental del piloto

Antes de medir, seleccionar documentos reales autorizados o material equivalente autorizado, registrar condiciones y separar muestras de ajuste y aceptación por hoja. Anotar identidad, versión, página, región y lectura esperada. Mantener todas las capturas de una misma hoja en la misma partición. No hay valores de precisión, rendimiento ni disponibilidad aprobados en este cierre.

| Frente | Qué se prueba y cómo se mide | Evidencia a entregar |
|---|---|---|
| Plantillas y equipos | Probar Letter y A4 con impresoras, cámaras y escáneres representativos. Variar escala y posición, rotación y perspectiva. Registrar éxito de alineación y completitud por formato y equipo. | Inventario de equipos y condiciones, versiones de plantilla, muestras anotadas y resultados por combinación. |
| Calidad y lectura | Incluir desenfoque, oscuridad, sobreexposición, recortes, marcas claras, débiles, múltiples y borradas, y blancos verificados. Comparar por región contra la anotación. Contar falsos positivos, falsos negativos, blancos mal clasificados y derivaciones con sus denominadores. | Tabla de resultados, casos discrepantes con evidencia visual protegida y justificación de los perfiles propuestos. |
| Identificación y páginas | Medir por separado lectura de marcas y atribución a estudiante, aplicación, versión y página. Probar documentos multipágina, páginas desordenadas, duplicadas y faltantes, QR ilegible o ajeno y plantilla incompatible. | Matriz de asociaciones correctas, rechazos, casos no resueltos y atribuciones erróneas. Trazas de corrección y exclusión. |
| Interrupciones y recuperación | Interrumpir el envío, perder el comprobante, simular caída tras recepción y antes de despacho, ausencia de respuesta OMR y pérdida de acuse tras persistir. Medir tiempo de recuperación, unidades recuperadas, trabajo repetido y efectos duplicados. | Línea de tiempo, claves e intentos y prueba de que se preservaron los originales y el trabajo aceptado. Incluir purga local y distinguir pendiente de recepción de documento persistido. D-07 y F-03 mantienen pendientes duración, protección y claves, cierre o reinicio, estado remoto indeterminado y eliminación segura. |
| Evidencia y restauración | Verificar acceso autorizado a originales y derivados, integridad por huella y restauración coordinada de base y documentos. Probar ausencia temporal de un objeto y su reconciliación. Registrar pérdida observable y tiempo de recuperación. | Inventario protegido de evidencias, resultado de restauración y registro de objetos huérfanos o referencias pendientes. |
| Concurrencia y expediente | Simular edición contra confirmación, dos confirmaciones de la misma revisión e invalidación concurrente. Verificar revisión vigente, transacción completa, unicidad y auditoría. | Estado previo y posterior, revisiones de nota, registros de auditoría y resultado esperado frente al observado. |

**Aprobación de resultados.** El equipo técnico prepara el corpus y las pruebas, entrega resultados reproducibles y propone límites con evidencia. El responsable de tecnología acepta técnicamente el piloto. La institución valida la representatividad, el formato utilizable, la tolerancia al error, la capacidad de revisión humana y las condiciones operativas y de conservación. Cualquier umbral candidato debe indicar métrica, denominador, versión de plantilla y algoritmo, equipos y muestra. Si no se supera la aceptación acordada, se ajusta el perfil, se reduce en forma explícita el ámbito de uso o se mantiene el bloqueo para la condición afectada. El compromiso de ejecutar este piloto puede aprobarse con el alcance funcional. Sus resultados condicionan la aceptación técnica y el uso real.

## 7. Riesgos que siguen abiertos

| Riesgo | Límite operativo |
|---|---|
| Identidad inconsistente o padrón desactualizado | Laravel bloquea identidades ambiguas al consultar y emitir. Sin fuente y responsables autorizados no se puede operar con expedientes reales. |
| Cuadernillo físico incorrecto | Un QR válido identifica la hoja. El cotejo entre cuadernillo, variante y hoja debe acordarse y probarse en aplicación real. |
| Captura o conectividad insuficientes | Medir por equipo y por entorno. Si el flujo en línea resulta insuficiente, revisar el alcance antes de operar. |
| Excepciones que impiden confirmar o corregir | Mantener bloqueo y revisión. La falta de autoridad o política no se suple con orden de llegada, confianza OMR ni ceros por defecto. |
| Custodia y recuperación insuficientes | La retención, los permisos, los respaldos y la capacidad disponible deben validarse antes de usar datos reales. |
| Compartición prematura | A-06 difiere DP-05. En el MVP no se implementa la compartición, y las pruebas se limitan al banco privado y al guardado optativo. |

## 8. Decisiones registradas y validaciones pendientes

Registrar las respuestas, responsables, fechas y observaciones en el [formulario de revisión institucional](revision-aprobacion-institucional.md).

- [ ] **D-01:** validar acceso de lectura a Cuaderno de Notas, estabilidad de claves, responsables de datos y contingencia.
- [x] **A-06 (proyecto):** Jheinel Brown adoptó DP-09 para el MVP y difirió DP-05. FR-002 y BNK-03 quedan fuera del alcance inicial.
- [ ] **D-03:** aprobar la suficiencia de la variante fija y el procedimiento de cotejo y cambios tras emisión.
- [ ] **D-02:** documentar custodia y retención del banco privado. Verificar propiedad, guardado optativo, revisiones e instantáneas con datos sintéticos.
- [ ] **D-05 y D-06:** aprobar las reglas ordinarias de participación, calificación, publicación y corrección puntual, y dejar expresamente identificadas las excepciones que permanecerán bloqueadas. Fijar escala, fórmula, precisión oficial y redondeo sin sustituirlos por valores de prueba.
- [ ] **D-07 y D-08:** validar condiciones operativas del MVP en línea, registro manual individual, campos de los informes internos y custodia. Las exportaciones quedan fuera del MVP.
- [ ] **D-04, D-09 y D-10:** aprobar el criterio de ejecución y quién acepta el piloto, el uso autorizado de sus documentos y las restricciones institucionales de custodia, conectividad y recuperación. Registrar como pendientes de evidencia el papel definitivo, los perfiles y los umbrales.
- [x] **Especificación completa:** aprobación institucional registrada en GOV-01. Las validaciones anteriores conservan su estado propio.

**Recomendación.** La especificación completa ya fue aprobada institucionalmente (GOV-01, 2026-12-15). A-06 quedó registrada: se difiere DP-05 para fase posterior y se adopta DP-09 para el MVP inicial (banco privado progresivo). D-01 a D-10 quedaron registradas con responsable/fecha/evidencia. Siguen pendientes validaciones/evidencias institucionales o técnicas indicadas por decisión (accesos/contingencia D-01, custodia D-02, pruebas D-04/D-10, formalizaciones institucionales de D-05/D-06/D-08/D-09/F-01 a F-04, etc.). Los resultados del piloto se requieren para aceptar la capacidad y calidad técnicas antes de operar con calificaciones reales.
